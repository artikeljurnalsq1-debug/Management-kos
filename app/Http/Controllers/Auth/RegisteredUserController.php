<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationCodeMail;
use App\Models\Kos;
use App\Models\RegistrationCode;
use App\Models\Tenant;
use App\Models\User;
use App\Support\AccountSwitcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): RedirectResponse
    {
        return redirect()->route('login');
    }

    public function store(Request $request): RedirectResponse
    {
        $isActivate = $request->filled('code');

        // Pendaftaran mandiri (langkah 1) hanya untuk Owner. Akun Admin & Penyewa
        // dibuat oleh pemilik kos melalui menu pengelolaan akun (privasi data kos).
        if (!$isActivate && $request->role !== 'owner') {
            return redirect()->back()->withInput()->with('error', 'Akun Admin dan Penyewa dibuat oleh pemilik kos. Silakan hubungi pemilik kos Anda untuk pembuatan akun.');
        }

        $needsOwnerSpace = false;

        $request->validate([
            'name' => $isActivate ? 'nullable|string|max:255' : 'required|string|max:255',
            'email' => $isActivate
                ? ['required', 'string', 'email', 'max:255']
                : ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => $isActivate ? 'nullable' : ['required', 'confirmed', Rules\Password::defaults()],
            'role' => $isActivate ? 'nullable|in:owner,admin,tenant' : 'required|in:owner',
            'code' => 'nullable|string|max:20',
            'owner_id' => ['nullable', 'integer'],
            'kos_id' => ['nullable', 'integer'],
        ]);

        if ($isActivate) {
            // ===== LANGKAH 2: pendaftar memasukkan kode unik dari programmer =====
            $code = RegistrationCode::where('code', strtoupper(trim($request->string('code'))))
                ->where('target_email', $request->string('email'))
                ->first();

            if (!$code) {
                throw ValidationException::withMessages([
                    'code' => 'Kode unik tidak ditemukan untuk email ini. Pastikan kode disalin lengkap dari email yang Anda terima.',
                ]);
            }

            if ($code->isUsed()) {
                throw ValidationException::withMessages([
                    'code' => 'Kode unik ini sudah pernah dipakai. Silakan minta kode baru kepada programmer.',
                ]);
            }

            if ($code->isExpired()) {
                throw ValidationException::withMessages([
                    'code' => 'Kode unik ini sudah kedaluwarsa. Silakan minta kode baru kepada programmer.',
                ]);
            }

            $user = User::where('email', $request->string('email'))
                ->where('is_active', false)
                ->first();

            if (!$user) {
                throw ValidationException::withMessages([
                    'email' => 'Tidak ada pendaftaran yang menunggu di email ini. Daftar dulu pada Langkah 1, atau akun Anda sudah aktif.',
                ]);
            }

            // Hak akses diambil dari kode unik, bukan dari input form.
            $activationData = ['is_active' => true, 'role' => $code->role];

            // Penempatan kos dipilih saat kode dibuat, sehingga akun langsung
            // tertaut ke owner/kos yang tepat (admin & penyewa terpisah per owner).
            if ($code->role !== 'owner' && $code->kos_id) {
                $activationData['kos_id'] = $code->kos_id;
            }

            $user->update($activationData);
            $user->seedMenuAccessDefaults();
            $code->markUsed($user);

            $previousUserId = auth()->id();

            Auth::login($user);

            // Simpan ke daftar multi-akun (jika registrasi dilakukan saat sudah
            // login lewat fitur "Tambah Akun"), agar akun baru bisa diganti-ganti.
            AccountSwitcher::remember($user);

            if ($previousUserId && (int) $previousUserId !== (int) $user->id) {
                $previous = User::find((int) $previousUserId);

                if ($previous) {
                    AccountSwitcher::remember($previous);
                }
            }

            // Penyewa: tautkan ke profil penghuni pada kos yang dipilih saat
            // mendaftar, agar kos aktif & data sewanya langsung terhubung.
            if ($user->role === 'tenant' && $user->kos_id) {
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

            return redirect()->route('dashboard')->with('success', 'Kode unik valid! Akun Anda aktif. Selamat datang.');
        }

        // ===== LANGKAH 1: pendaftar isi nama+email+password =====
        $kosId = $needsOwnerSpace ? $request->integer('kos_id') : null;

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => $request->role,
            'kos_id' => $kosId,
            'is_active' => false,
        ]);

        // Kode unik dibuat & dikirim OTOMATIS ke email pendaftar (tanpa menunggu programmer).
        $code = RegistrationCode::generate($request->role, $request->email, 7, $user->id, $kosId);

        try {
            Mail::to($request->email)->send(new RegistrationCodeMail($code));
            $mailMessage = 'Kode unik telah dikirim otomatis ke <strong>' . $request->email . '</strong>.';
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal mengirim kode registrasi: ' . $e->getMessage(), ['email' => $request->email]);
            $mailMessage = 'Email kode unik tidak terkirim. Hubungi programmer untuk mendapatkan kode unik Anda.';
        }

        // Langkah 1 selesai → buang sesi lama agar cookie & token CSRF selalu segar,
        // lalu lanjut ke halaman khusus kode unik (langkah 2).
        $request->session()->regenerate();

        return redirect()->route('register.code', ['email' => $request->email])
            ->with('status', 'Pendaftaran berhasil! ' . $mailMessage . ' Masukkan kode unik Anda di halaman langkah kedua untuk mengaktifkan akun.');
    }

    public function activate(Request $request)
    {
        return view('auth.activate', [
            'email' => $request->query('email', ''),
        ]);
    }
}