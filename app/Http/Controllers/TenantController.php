<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use App\Models\Tenant;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $isTenant = auth()->user()->role === 'tenant';

        // Penyewa melihat profilnya sendiri sekaligus penghuni yang ia tambahkan
        // (semua record tenant yang tertaut ke akun ini). Scope kos dilepas agar
        // tetap terlihat walau akun belum memilih kos.
        $query = $isTenant
            ? Tenant::withoutGlobalScope('belongs_to_kos')->with('kos:id,name')->withCount('rentals')
            : Tenant::with('kos:id,name')->withCount('rentals');

        if ($isTenant) {
            $query->where('user_id', auth()->id());
        }

        if ($request->filled('kos_id')) {
            $query->where('kos_id', $request->kos_id);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('identity_number', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tenants = $query->orderBy('name')->paginate(10)->withQueryString();

        $kosList = Kos::orderBy('name')->get(['id', 'name']);

        return view('tenants.index', [
            'tenants' => $tenants,
            'myProfile' => $isTenant ? auth()->user()->ownTenantProfile() : null,
            'kosList' => $kosList,
        ]);
    }

    public function create()
    {
        // Penyewa hanya boleh punya satu data penghuni. Bila sudah ada,
        // arahkan ke form perbarui, bukan menambah data baru.
        if (auth()->user()->role === 'tenant') {
            $profile = auth()->user()->ownTenantProfile();

            if ($profile) {
                return redirect()->route('tenants.edit', $profile->id)
                    ->with('status', 'Anda hanya memiliki satu data penghuni. Silakan perbarui data Anda.');
            }
        }

        return view('tenants.create');
    }

    public function store(Request $request)
    {
        // Cegah penyewa menambah lebih dari satu data penghuni.
        if (auth()->user()->role === 'tenant' && auth()->user()->ownTenantProfile()) {
            return redirect()->route('tenants.index')
                ->with('error', 'Anda hanya dapat melengkapi data penghuni satu kali. Silakan perbarui data Anda yang sudah ada.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'identity_number' => 'nullable|string|max:20|unique:tenants,identity_number',
            'birth_date' => 'nullable|date|before:today',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'gender' => 'nullable|in:male,female',
            'address' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'photo_identity' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'photo_ktp' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only([
            'name', 'identity_number', 'birth_date', 'phone', 'email',
            'gender', 'address', 'status',
        ]);

        foreach (['photo', 'photo_identity', 'photo_ktp'] as $field) {
            if ($request->hasFile($field)) {
                $data[$field] = $request->file($field)->store('tenants', 'public');
            }
        }

        $tenant = Tenant::create($data);

        if (auth()->user()->role === 'tenant') {
            $tenant->update(['user_id' => auth()->id(), 'status' => 'active']);
        }

        return redirect()->route('tenants.index')->with('success', 'Penghuni berhasil ditambahkan.');
    }

    public function show(string $id)
    {
        $query = Tenant::with([
            'kos:id,name',
            'rentals' => fn ($q) => $q->with('room')->latest(),
            'invoices' => fn ($q) => $q->latest(),
            'payments' => fn ($q) => $q->with('invoice')->latest(),
        ]);

        if (auth()->user()->role === 'tenant') {
            $query->withoutGlobalScope('belongs_to_kos');
        }

        $tenant = $query->findOrFail($id);

        if (auth()->user()->role === 'tenant') {
            abort_unless($tenant->user_id === auth()->id(), 403, 'Anda hanya dapat melihat data Anda sendiri.');
        }

        return view('tenants.show', compact('tenant'));
    }

    public function edit(string $id)
    {
        $query = Tenant::query();

        if (auth()->user()->role === 'tenant') {
            $query->withoutGlobalScope('belongs_to_kos');
        }

        $tenant = $query->findOrFail($id);

        $user = auth()->user();
        abort_unless(
            in_array($user->role, ['owner', 'admin']) || ($user->role === 'tenant' && $tenant->user_id === $user->id),
            403,
            'Anda tidak berhak mengubah data ini.'
        );

        return view('tenants.edit', compact('tenant'));
    }

    public function update(Request $request, string $id)
    {
        $query = Tenant::query();

        if (auth()->user()->role === 'tenant') {
            $query->withoutGlobalScope('belongs_to_kos');
        }

        $tenant = $query->findOrFail($id);

        $user = auth()->user();
        abort_unless(
            in_array($user->role, ['owner', 'admin']) || ($user->role === 'tenant' && $tenant->user_id === $user->id),
            403,
            'Anda tidak berhak mengubah data ini.'
        );

        $request->validate([
            'name' => 'required|string|max:255',
            'identity_number' => 'nullable|string|max:20|unique:tenants,identity_number,' . $tenant->id,
            'birth_date' => 'nullable|date|before:today',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'gender' => 'nullable|in:male,female',
            'address' => 'nullable|string',
            'status' => auth()->user()->role === 'tenant' ? 'nullable|in:active,inactive' : 'required|in:active,inactive',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'photo_identity' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'photo_ktp' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only([
            'name', 'identity_number', 'birth_date', 'phone', 'email',
            'gender', 'address', 'status',
        ]);

        if (auth()->user()->role === 'tenant') {
            $data['status'] = $tenant->status;
            $data['user_id'] = $tenant->user_id;
        }

        foreach (['photo', 'photo_identity', 'photo_ktp'] as $field) {
            if ($request->hasFile($field)) {
                if ($tenant->{$field}) {
                    \Storage::disk('public')->delete($tenant->{$field});
                }
                $data[$field] = $request->file($field)->store('tenants', 'public');
            }
        }

        $tenant->update($data);

        return redirect()->route('tenants.index')->with('success', 'Penghuni berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        abort_unless(in_array(auth()->user()->role, ['owner', 'admin']), 403, 'Hanya owner dan admin yang dapat menghapus data.');

        $tenant = Tenant::findOrFail($id);

        if ($tenant->rentals()->where('status', 'active')->exists()) {
            return redirect()->route('tenants.index')->with('error', 'Penghuni dengan sewa aktif tidak dapat dihapus.');
        }

        foreach (['photo', 'photo_identity', 'photo_ktp'] as $field) {
            if ($tenant->{$field}) {
                \Storage::disk('public')->delete($tenant->{$field});
            }
        }

        $tenant->delete();

        return redirect()->route('tenants.index')->with('success', 'Penghuni berhasil dihapus.');
    }
}