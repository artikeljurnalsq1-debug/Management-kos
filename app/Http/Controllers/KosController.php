<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use App\Support\KosContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KosController extends Controller
{
    // Helper: hanya owner yang boleh.
    private function guardOwner(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'owner', 403, 'Hanya owner yang berhak mengelola kos.');
    }

    // Ambil kos milik owner login; 404 bila bukan miliknya.
    private function findOwned(int $id): Kos
    {
        $this->guardOwner();

        return Kos::where('owner_id', auth()->id())->findOrFail($id);
    }

    public function index()
    {
        $this->guardOwner();

        $kosList = KosContext::owned();

        return view('kos.index', compact('kosList'));
    }

    public function create()
    {
        $this->guardOwner();

        return view('kos.create');
    }

    public function store(Request $request)
    {
        $this->guardOwner();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
        ]);

        $kos = new Kos([
            'name' => $data['name'],
            'owner_id' => auth()->id(),
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => true,
        ]);
        $kos->save();

        // Kos pertama milik owner otomatis jadi kos aktif.
        if (KosContext::activeId() === null) {
            KosContext::setActive($kos->id);
        }

        return redirect()
            ->route('kos.index')
            ->with('success', "Kos \"{$kos->name}\" berhasil ditambahkan.");
    }

    public function edit(int $id)
    {
        $kos = $this->findOwned($id);

        return view('kos.edit', compact('kos'));
    }

    public function update(Request $request, int $id)
    {
        $kos = $this->findOwned($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
        ]);

        $kos->update([
            'name' => $data['name'],
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('kos.index')
            ->with('success', "Kos \"{$kos->name}\" berhasil diperbarui.");
    }

    public function destroy(int $id)
    {
        $kos = $this->findOwned($id);

        // Cegah hapus bila masih ada relasi penting.
        if ($kos->rooms()->exists() || $kos->tenants()->exists() || $kos->rentals()->exists()) {
            return redirect()
                ->route('kos.index')
                ->with('error', "Kos \"{$kos->name}\" masih memiliki data kamar/penghuni/sewa. Hapus data tersebut dulu.");
        }

        $kos->delete();

        // Reset kos aktif bila yang dihapus adalah kos aktif.
        if (KosContext::activeId() === $kos->id) {
            KosContext::setActive(null);
        }

        return redirect()
            ->route('kos.index')
            ->with('success', "Kos \"{$kos->name}\" berhasil dihapus.");
    }

    /** Ganti kos aktif (owner). */
    public function switchKos(Request $request, int $id)
    {
        $this->guardOwner();

        $ok = KosContext::setActive($id, auth()->user());
        if (!$ok) {
            return redirect()
                ->back()
                ->with('error', 'Kos tidak valid.');
        }

        $kos = Kos::find($id);

        return redirect()
            ->back()
            ->with('success', 'Kos aktif sekarang: ' . ($kos->name ?? '-') . '.');
    }
}
