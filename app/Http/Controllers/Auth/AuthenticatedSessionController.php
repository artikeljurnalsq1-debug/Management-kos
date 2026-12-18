<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Kos;
use App\Models\User;
use App\Support\AccountSwitcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        $switchMode = request()->routeIs('switcher.add');

        // Privasi: daftar owner/kos tidak ditampilkan di halaman login publik
        // agar data pengelola kos tidak bocor. Akun Admin/Penyewa dibuat oleh Owner.
        $kosList = collect();
        $owners = collect();

        return view('auth.login', compact('switchMode', 'kosList', 'owners'));
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $switchMode = $request->routeIs('switcher.add.store') || $request->boolean('switch');
        $previousUserId = auth()->id();

        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        AccountSwitcher::remember($user);

        if ($switchMode && $previousUserId && (int) $previousUserId !== (int) $user->id) {
            $previous = User::find((int) $previousUserId);

            if ($previous) {
                AccountSwitcher::remember($previous);
            }
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Halaman pemilihan akun yang tersimpan (setelah keluar dari satu akun).
     */
    public function choose(): View
    {
        $accounts = AccountSwitcher::all();

        return view('auth.choose-account', compact('accounts'));
    }

    /**
     * Pindah ke akun lain yang tersimpan di daftar akun.
     */
    public function switchAccount(Request $request): RedirectResponse
    {
        $request->validate(['user_id' => 'required|integer']);

        $slot = AccountSwitcher::find((int) $request->user_id);

        if (!$slot) {
            return redirect()->back()->with('error', 'Akun tidak ditemukan dalam daftar akun Anda.');
        }

        $user = User::find((int) $slot['user_id']);

        if (!$user || (bool) $user->is_active === false) {
            AccountSwitcher::remove((int) $slot['user_id']);

            return redirect()->back()->with('error', 'Akun tersebut tidak dapat digunakan dan telah dihapus dari daftar.');
        }

        Auth::loginUsingId((int) $user->id);

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    /**
     * Hapus satu akun dari daftar akun (masih login user aktif lain tidak hilang).
     */
    public function removeAccount(Request $request, int $userId): RedirectResponse
    {
        AccountSwitcher::remove($userId);

        return redirect()->back()->with('success', 'Akun dihapus dari daftar akun.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $userId = auth()->id();

        Auth::guard('web')->logout();

        if ($userId) {
            AccountSwitcher::remove((int) $userId);
        }

        $request->session()->regenerate();

        $request->session()->regenerateToken();

        if (AccountSwitcher::count() > 0) {
            return redirect()->route('switcher.landing');
        }

        return redirect('/');
    }
}
