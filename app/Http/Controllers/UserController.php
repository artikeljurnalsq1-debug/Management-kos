<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use App\Models\RegistrationCode;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UserController extends Controller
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

        // Programmer: seluruh kos.
        return Kos::orderBy('name')->get(['id', 'name']);
    }

    /**
     * Batasi daftar pengguna sesuai pemilik data: owner hanya melihat akunnya
     * sendiri + akun yang menempel pada kos miliknya; admin hanya kosnya.
     */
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

    /** Batasi daftar kode registrasi pada owner/kos yang relevan. */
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
        $viewer = auth()->user();

        // Owner diarahkan ke menu khusus "Akun Admin/Penyewa" agar tidak melihat data owner lain.
        if ($viewer && $viewer->role === 'owner') {
            return redirect()->route('owner-accounts.index');
        }

        $users = $this->visibleUsers(User::with('kos:id,name'))->orderBy('name')->paginate(10);
        $registrationCodes = $this->visibleCodes(RegistrationCode::with(['user', 'kos']))->latest()->get();
        $pendingUsers = $this->visibleUsers(User::where('is_active', false))->latest()->get();
        $kosList = $this->assignableKos();
        $ownerGroups = $this->ownerGroups();

        return view('users.index', compact('users', 'registrationCodes', 'pendingUsers', 'kosList', 'ownerGroups'));
    }

    /**
     * Rekap "siapa ikut owner mana": tiap owner yang boleh dilihat login ini
     * beserta daftar kos, admin, dan penyewa yang menempel padanya.
     *
     * Programmer melihat semua owner, owner hanya miliknya, admin owner kosnya.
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
        $kosList = $this->assignableKos();

        return view('users.create', compact('kosList'));
    }

    public function store(Request $request)
    {
        $kosIds = $this->assignableKos()->pluck('id')->all();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => 'required|in:owner,admin,tenant',
            'kos_id' => ['nullable', 'integer', Rule::in($kosIds)],
        ]);

        if (in_array($request->role, ['admin', 'tenant'], true) && !$request->filled('kos_id')) {
            return redirect()->back()->withInput()->with('error', 'Admin dan Penyewa wajib ditautkan ke satu kos yang Anda kelola.');
        }

        $kosId = in_array($request->role, ['admin', 'tenant'], true) ? $request->integer('kos_id') : null;

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => $request->role,
            'kos_id' => $kosId,
            'is_active' => true,
        ]);

        $user->seedMenuAccessDefaults();

        // Penyewa: buat/tautkan profil penghuni pada kos yang dipilih agar langsung terhubung.
        if ($user->role === 'tenant') {
            Tenant::withoutGlobalScopes()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'kos_id' => $kosId,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => 'active',
                ]
            );
        }

        $label = User::roleLabel($user->role);
        return redirect()->route('users.index')->with('success', "Akun {$label} berhasil dibuat dan dapat langsung digunakan untuk login.");
    }

    public function edit(string $id)
    {
        $user = $this->visibleUsers(User::query())->findOrFail($id);
        $kosList = $this->assignableKos();

        return view('users.edit', compact('user', 'kosList'));
    }

    public function update(Request $request, string $id)
    {
        $user = $this->visibleUsers(User::query())->findOrFail($id);
        $kosIds = $this->assignableKos()->pluck('id')->all();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'role' => 'required|in:owner,admin,tenant',
            'kos_id' => ['nullable', 'integer', Rule::in($kosIds)],
        ]);

        if ($user->id === auth()->id() && $request->role !== $user->role) {
            return redirect()->back()->with('error', 'Tidak dapat mengubah role akun sendiri.');
        }

        if (in_array($request->role, ['admin', 'tenant'], true) && !$request->filled('kos_id')) {
            return redirect()->back()->withInput()->with('error', 'Admin dan Penyewa wajib ditautkan ke satu kos.');
        }

        $kosId = in_array($request->role, ['admin', 'tenant'], true) ? $request->integer('kos_id') : null;

        $data = $request->except('password');
        $data['kos_id'] = $kosId;

        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $user->update($data);

        if ($user->wasChanged('role')) {
            $user->menuAccess()->delete();
            $user->seedMenuAccessDefaults();
        }

        // Sinkronkan profil penghuni bila role adalah tenant.
        if ($user->role === 'tenant') {
            Tenant::withoutGlobalScopes()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'kos_id' => $kosId,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => 'active',
                ]
            );
        }

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $user = $this->visibleUsers(User::query())->findOrFail($id);

        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}