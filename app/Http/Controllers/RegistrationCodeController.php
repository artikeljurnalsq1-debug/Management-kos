<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationCodeMail;
use App\Models\Kos;
use App\Models\RegistrationCode;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class RegistrationCodeController extends Controller
{
    /** Daftar kos yang boleh ditautkan oleh pengguna yang sedang login. */
    private function assignableKos()
    {
        $user = auth()->user();

        if ($user->role === 'owner') {
            return Kos::where('owner_id', $user->id)->orderBy('name')->get(['id', 'name']);
        }

        if ($user->role === 'admin') {
            return $user->kos_id
                ? Kos::where('id', $user->kos_id)->get(['id', 'name'])
                : Kos::whereRaw('1 = 0')->get(['id', 'name']);
        }

        return Kos::orderBy('name')->get(['id', 'name']);
    }

    private function visibleUsers($query)
    {
        $user = auth()->user();

        if ($user->role === 'owner') {
            $kosIds = Kos::where('owner_id', $user->id)->pluck('id');

            return $query->where(function ($q) use ($user, $kosIds) {
                $q->where('id', $user->id)->orWhereIn('kos_id', $kosIds);
            });
        }

        if ($user->role === 'admin') {
            return $query->where(function ($q) use ($user) {
                $q->where('id', $user->id)->orWhere('kos_id', $user->kos_id);
            });
        }

        return $query;
    }

    private function visibleCodes($query)
    {
        $user = auth()->user();

        if ($user->role === 'owner') {
            $kosIds = Kos::where('owner_id', $user->id)->pluck('id');

            return $query->where(function ($q) use ($user, $kosIds) {
                $q->where('created_by', $user->id)->orWhereIn('kos_id', $kosIds);
            });
        }

        if ($user->role === 'admin') {
            return $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)->orWhere('kos_id', $user->kos_id);
            });
        }

        return $query;
    }

    public function index()
    {
        $users = $this->visibleUsers(User::with('kos:id,name'))->orderBy('name')->paginate(10);
        $registrationCodes = $this->visibleCodes(RegistrationCode::with(['user', 'kos']))->latest()->get();
        $pendingUsers = $this->visibleUsers(User::where('is_active', false))->latest()->get();
        $kosList = $this->assignableKos();
        $ownerGroups = $this->ownerGroups();

        return view('users.index', compact('users', 'registrationCodes', 'pendingUsers', 'kosList', 'ownerGroups'));
    }

    /**
     * Rekap "siapa ikut owner mana" untuk tampilan users.index (sama dengan UserController).
     */
    private function ownerGroups(): array
    {
        $viewer = auth()->user();

        if ($viewer->role === 'owner') {
            $kosList = Kos::where('owner_id', $viewer->id)->orderBy('name')->get();
            $owners = collect([$viewer]);
        } elseif ($viewer->role === 'admin') {
            $kosList = Kos::where('id', $viewer->kos_id)->get();
            $ownerIds = $kosList->pluck('owner_id')->filter()->unique();
            $owners = User::whereIn('id', $ownerIds)->get();
        } else {
            $kosList = Kos::orderBy('name')->get();
            $owners = User::where('role', 'owner')->orderBy('name')->get();
        }

        $kosIds = $kosList->pluck('id');
        $adminsByKos = $kosIds->isEmpty() ? collect() : User::with('kos:id,name,owner_id')
            ->where('role', 'admin')
            ->whereIn('kos_id', $kosIds)
            ->get()
            ->groupBy('kos_id');

        $tenantsByKos = $kosIds->isEmpty() ? collect() : Tenant::withoutGlobalScope('belongs_to_kos')
            ->with('user:id,name,email,role')
            ->whereIn('kos_id', $kosIds)
            ->get()
            ->groupBy('kos_id');

        $groups = [];
        foreach ($owners as $owner) {
            $ownKos = $kosList->where('owner_id', $owner->id)->values();
            $admins = $ownKos->flatMap(fn ($k) => $adminsByKos->get($k->id, collect()))->unique('id')->sortBy('name')->values();
            $tenants = $ownKos->flatMap(fn ($k) => $tenantsByKos->get($k->id, collect()))->unique('id')->sortBy('name')->values();

            $groups[] = [
                'owner' => $owner,
                'kos' => $ownKos,
                'admins' => $admins,
                'tenants' => $tenants,
            ];
        }

        return $groups;
    }

    public function create()
    {
        return redirect()->route('registration-codes.index');
    }

    public function store(Request $request)
    {
        $kosIds = $this->assignableKos()->pluck('id')->all();

        $request->validate([
            'role' => 'required|in:owner,admin,tenant',
            'kos_id' => ['nullable', 'integer', Rule::in($kosIds)],
            'target_email' => 'nullable|string|email',
            'expire_days' => 'nullable|integer|min:1|max:30',
        ]);

        if ($request->role === 'admin' && !$request->filled('kos_id')) {
            return redirect()->back()->with('error', 'Kode untuk Admin wajib ditautkan ke satu kos.');
        }

        $code = RegistrationCode::generate(
            $request->role,
            $request->filled('target_email') ? $request->target_email : null,
            $request->filled('expire_days') ? (int) $request->expire_days : 7,
            null,
            $request->integer('kos_id')
        );

        $sent = null;
        if ($code->target_email) {
            Mail::to($code->target_email)->send(new RegistrationCodeMail($code));
            $sent = $code->target_email;
        }

        $isProgrammer = auth()->user()?->role === 'programmer';

        $message = 'Kode registrasi ' . ($isProgrammer ? '<strong>' . $code->code . '</strong>' : '(kode disembunyikan)')
            . ' untuk <strong>' . RegistrationCode::roleLabel($code->role) . '</strong> berhasil dibuat.';
        $message .= $sent ? ' Kode dikirim otomatis ke <strong>' . $sent . '</strong>.' : ' Email tujuan kosong, kirim manual dengan menekan tombol "Kirim".';

        return redirect()->route('users.index')->with('success', $message);
    }

    public function send(Request $request, string $id)
    {
        $code = RegistrationCode::findOrFail($id);

        $request->validate([
            'target_email' => 'required|string|email',
        ]);

        $code->update(['target_email' => $request->target_email]);

        Mail::to($code->target_email)->send(new RegistrationCodeMail($code));

        $isProgrammer = auth()->user()?->role === 'programmer';

        return redirect()->route('users.index')->with('success', 'Kode registrasi ' . ($isProgrammer ? '<strong>' . $code->code . '</strong>' : '(kode disembunyikan)') . ' dikirim otomatis ke <strong>' . $code->target_email . '</strong>.');
    }

    public function destroy(string $id)
    {
        $code = RegistrationCode::findOrFail($id);

        $code->delete();

        return redirect()->route('users.index')->with('success', 'Kode registrasi berhasil dihapus.');
    }
}