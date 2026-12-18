<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Registrasi Kos Management</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f8;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f8;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08);">
                    <tr>
                        <td style="background-color:#0d6efd;padding:28px 32px;text-align:center;color:#ffffff;">
                            <h1 style="margin:0;font-size:20px;">Kos Management</h1>
                            <p style="margin:6px 0 0;opacity:.9;font-size:13px;">Aplikasi Manajemen Kos</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 8px;">Halo,</p>
                            <p style="margin:0 0 20px;color:#333;">
                                Berikut adalah <strong>kode unik registrasi</strong> Anda untuk mendaftar sebagai
                                <strong>{{ \App\Models\RegistrationCode::roleLabel($registrationCode->role) }}</strong>.
                            </p>

                            <div style="background-color:#f0f6ff;border:2px dashed #0d6efd;border-radius:8px;text-align:center;padding:20px;margin:0 0 20px;">
                                <span style="font-size:28px;font-weight:bold;letter-spacing:4px;color:#0d6efd;">
                                    {{ $registrationCode->code }}
                                </span>
                            </div>

                            <p style="margin:0 0 16px;color:#333;font-size:14px;line-height:1.6;">
                                Gunakan kode tersebut saat membuat akun baru di halaman login aplikasi
                                (pilih <em>Daftar Akun Baru</em>), lalu lengkapi nama, email, dan password Anda.
                                @if($registrationCode->expires_at)
                                <br>Kode berlaku hingga <strong>{{ $registrationCode->expires_at->format('d M Y H:i') }}</strong> dan hanya dapat dipakai satu kali.
                                @endif
                            </p>

                            <p style="margin:0;color:#999;font-size:12px;line-height:1.5;">
                                Email ini dikirim otomatis oleh sistem. Jika Anda tidak merasa meminta kode ini, abaikan email ini.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f8f9fa;padding:16px 32px;text-align:center;color:#adb5bd;font-size:12px;">
                            Kos Management &copy; {{ date('Y') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>