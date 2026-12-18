<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class OwnerAccountController extends Controller
{
    private function guardOwner(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'owner', 403, 'Hanya owner yang dapat mengelola akun admin dan penyewa.');
    }

    private function ownedKos()
    {
        return Kos::where('owner_id', auth()->id())->orderBy('name')->get(['id', 'name']);
    }

    private function ownedKosIds(): array
    {
        return $this->ownedKos()->pluck('id')->all();
    }

    private function managedUsersQuery()
    {
        $this->guardOwner();
        $kosIds = $this->ownedKosIds();

        return User::with('kos:id,name')
            ->whereIn('role', ['admin', 'tenant'])
            ->whereIn('kos_id', $kosIds);
    }

    public function index()
    {
        $this->guardOwner();
        $kosIds = $this->ownedKosIds();

        $users = $this->managedUsersQuery()->orderBy('role')->orderBy('name')->paginate(15);
        $kosList = $this->ownedKos();

        $summary = [
            'kos' => count($kosIds),
            'admin' => User::where('role', 'admin')->whereIn('kos_id', $kosIds)->count(),
            'tenant' => User::where('role', 'tenant')->whereIn('kos_id', $kosIds)->count(),
        ];

        return view('owner-accounts.index', compact('users', 'kosList', 'summary'));
    }

    public function create()
    {
        $this->guardOwner();
        $kosList = $this->ownedKos();

        return view('owner-accounts.create', compact('kosList'));
    }

    public function store(Request $request)
    {
        $this->guardOwner();
        $kosIds = $this->ownedKosIds();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => 'required|in:admin,tenant',
            'kos_id' => ['required', 'integer', Rule::in($kosIds)],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => $request->role,
            'kos_id' => $request->integer('kos_id'),
            'is_active' => true,
        ]);

        $user->seedMenuAccessDefaults();

        if ($user->role === 'tenant') {
            Tenant::withoutGlobalScopes()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'kos_id' => $user->kos_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => 'active',
                ]
            );
        }

        $label = User::roleLabel($user->role);

        return redirect()->route('owner-accounts.index')
            ->with('success', "Akun {$label} berhasil dibuat. Akun ini hanya terhubung ke kos Anda.");
    }

    public function edit(string $id)
    {
        $this->guardOwner();
        $user = $this->managedUsersQuery()->findOrFail($id);
        $kosList = $this->ownedKos();

        return view('owner-accounts.edit', compact('user', 'kosList'));
    }

    public function update(Request $request, string $id)
    {
        $this->guardOwner();
        $user = $this->managedUsersQuery()->findOrFail($id);
        $kosIds = $this->ownedKosIds();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'role' => 'required|in:admin,tenant',
            'kos_id' => ['required', 'integer', Rule::in($kosIds)],
        ]);

        $data = $request->only(['name', 'email', 'role']);
        $data['kos_id'] = $request->integer('kos_id');
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $user->update($data);

        if ($user->wasChanged('role')) {
            $user->menuAccess()->delete();
            $user->seedMenuAccessDefaults();
        }

        if ($user->role === 'tenant') {
            Tenant::withoutGlobalScopes()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'kos_id' => $user->kos_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => 'active',
                ]
            );
        }

        return redirect()->route('owner-accounts.index')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $this->guardOwner();
        $user = $this->managedUsersQuery()->findOrFail($id);
        $user->delete();

        return redirect()->route('owner-accounts.index')
            ->with('success', 'Akun berhasil dihapus.');
    }
}
