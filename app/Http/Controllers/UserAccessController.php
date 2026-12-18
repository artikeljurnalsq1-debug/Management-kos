<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserAccessController extends Controller
{
    private function visibleUser(User $user): User
    {
        $viewer = auth()->user();
        if (!$viewer) {
            abort(403);
        }

        if ($viewer->role === 'programmer') {
            return $user;
        }

        if ($viewer->role === 'owner') {
            $kosIds = \App\Models\Kos::where('owner_id', $viewer->id)->pluck('id');
            $allowed = $user->id === $viewer->id || ($user->kos_id && $kosIds->contains($user->kos_id));
            abort_unless($allowed, 403, 'Anda tidak berhak mengatur akses akun ini.');
            return $user;
        }

        if ($viewer->role === 'admin') {
            $allowed = $user->id === $viewer->id || (int) $user->kos_id === (int) $viewer->kos_id;
            abort_unless($allowed, 403, 'Anda tidak berhak mengatur akses akun ini.');
            return $user;
        }

        abort(403);
    }

    public const MENU_LABELS = [
        'dashboard' => 'Dashboard',
        'rooms' => 'Kamar',
        'tenants' => 'Penghuni',
        'rentals' => 'Sewa',
        'invoices' => 'Tagihan',
        'payments' => 'Pembayaran',
        'payment-accounts' => 'Nomor Pembayaran',
        'incomes' => 'Pemasukan',
        'expenses' => 'Pengeluaran',
        'finance-analysis' => 'Analisis Keuangan',
        'reports' => 'Laporan',
        'users' => 'Pengguna',
        'registration-codes' => 'Kode Unik',
    ];

    public function edit(User $user): View
    {
        $user = $this->visibleUser($user);
        // Jika akses belum pernah diatur (null = semua terbuka), centang semua
        // sehingga pemilik pengaturan tinggal menghapus centang menu yang dilarang.
        $current = $user->allowedMenus();

        return view('users.access', compact('user', 'current'));
    }

    public function my(): View
    {
        $user = auth()->user();
        $roleMenus = User::MENU_DEFAULTS[$user->role] ?? array_keys(self::MENU_LABELS);

        return view('users.my-access', compact('user', 'roleMenus'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $user = $this->visibleUser($user);
        $menus = array_keys(self::MENU_LABELS);

        $request->validate([
            'menus' => 'nullable|array',
            'menus.*' => 'in:' . implode(',', $menus),
        ]);

        $selected = array_values(array_unique((array) $request->input('menus', [])));

        $user->menuAccess()->delete();

        foreach ($selected as $menu) {
            $user->menuAccess()->create(['menu' => $menu]);
        }

        return redirect()->route('users.index')
            ->with('success', 'Hak akses menu untuk <strong>' . e($user->name) . '</strong> berhasil diperbarui.');
    }
}