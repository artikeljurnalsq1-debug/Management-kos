<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

        <style>
            :root {
                --kos-primary: #1050f0;
                --kos-primary-dark: #0c3fd0;
                --kos-primary-soft: #e8efff;
            }
            body {
                background: linear-gradient(160deg, #e8efff 0%, #f0f2f7 55%, #f8f9fc 100%);
                min-height: 100vh;
            }
            .auth-wrap {
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1.5rem;
            }
            .auth-card {
                max-width: 520px;
                width: 100%;
                border-radius: 20px;
                border: 0;
                box-shadow: 0 18px 50px rgba(16, 80, 240, .12);
                overflow: hidden;
            }
            .auth-header {
                background: linear-gradient(135deg, #001a4d 0%, #0a3ec8 100%);
                padding: 1.75rem 1.75rem 1.5rem;
            }
            .auth-icon {
                width: 54px;
                height: 54px;
                border-radius: 14px;
                background: rgba(255, 255, 255, .14);
                color: #fff;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 1.5rem;
            }
            .btn-primary { background-color: var(--kos-primary); border-color: var(--kos-primary); }
            .btn-primary:hover, .btn-primary:focus { background-color: var(--kos-primary-dark); border-color: var(--kos-primary-dark); }
            .form-control:focus, .form-select:focus {
                border-color: var(--kos-primary);
                box-shadow: 0 0 0 .2rem rgba(16, 80, 240, .15);
            }
            .role-btn { border-radius: .6rem; white-space: nowrap; font-size: 0.95rem; }
            .nav-tabs .nav-link { white-space: nowrap; }
            @media (max-width: 480px) {
                .role-btn { font-size: 0.82rem; padding: .45rem .35rem; }
                .nav-tabs .nav-link { font-size: 0.9rem; padding: .55rem .4rem; }
            }
        </style>
    </head>
    <body>
        <div class="auth-wrap">
            <div class="auth-card card">
                <div class="auth-header text-center">
                    <span class="auth-icon mb-2"><i class="bi bi-buildings"></i></span>
                    <h1 class="h4 mb-1 text-white fw-bold">Kos Management</h1>
                    <p class="mb-0 small" style="color:#b9c8ec;">Sistem Manajemen Kos</p>
                </div>
                <div class="card-body p-4 p-md-5">
                    {{ $slot }}
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
</html>