<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <title>Masuk Petugas · Posyandu Desa Alastengah</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/brand/logo-mark.svg') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}" rel="stylesheet">
    <style>
        .login-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .login-card {
            width: 100%;
            max-width: 440px;
            background: var(--color-bg-card);
            border: 1px solid var(--color-border);
            border-radius: 16px;
            box-shadow: var(--shadow-soft);
            padding: 36px 32px;
        }
        .login-head {
            text-align: center;
            margin-bottom: 26px;
        }
        .login-emblem {
            width: 78px;
            height: 78px;
            border-radius: 50%;
            margin: 0 auto 14px;
        }
        .login-kicker {
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--color-accent-ochre);
            margin-bottom: 4px;
        }
        .login-title {
            margin: 0 0 4px;
            font-family: var(--font-display);
            font-size: 1.65rem;
            font-weight: 700;
            line-height: 1.2;
            color: var(--color-text-primary);
        }
        .login-sub {
            font-size: 14.5px;
            color: var(--color-text-secondary);
        }
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .login-field label {
            display: block;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--color-text-primary);
            margin-bottom: 6px;
        }
        .login-input-wrap {
            position: relative;
        }
        .login-input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1.5px solid var(--color-border);
            border-radius: 10px;
            background: var(--color-bg-card);
            color: var(--color-text-primary);
            font-family: var(--font-sans);
            font-size: 16px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .login-input.has-toggle {
            padding-right: 46px;
        }
        .login-input:focus {
            border-color: var(--color-border-focus);
            box-shadow: 0 0 0 3px rgba(27, 67, 50, 0.1);
        }
        .login-eye {
            position: absolute;
            top: 50%;
            right: 8px;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--color-text-secondary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .login-eye:hover {
            color: var(--color-primary);
            background: var(--color-bg-subtle);
        }
        .login-remember {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 600;
            color: var(--color-text-secondary);
            cursor: pointer;
        }
        .login-remember input {
            width: 16px;
            height: 16px;
            accent-color: var(--color-primary);
        }
        .login-divider {
            height: 1px;
            background: var(--color-border);
            margin: 22px 0 18px;
        }
        .login-foot {
            text-align: center;
            font-size: 12.5px;
            color: var(--color-text-secondary);
            margin-top: 14px;
        }
        @media (max-width: 480px) {
            .login-card { padding: 28px 20px; }
        }
    </style>
</head>
<body>
<main class="login-wrap">
    <div class="login-card">
        <div class="login-head">
            <img src="{{ asset('assets/brand/logo-emblem.png') }}"
                 alt="Emblem Posyandu Desa Alastengah"
                 width="78"
                 height="78"
                 class="login-emblem">
            <div class="login-kicker">Panel Kader &amp; Petugas</div>
            <h1 class="login-title">Posyandu Desa Alastengah</h1>
            <div class="login-sub">Sistem Data Penerima MBG</div>
        </div>

        @if ($errors->any())
            <div class="lookup-msg-error" role="alert" style="margin-top:0;margin-bottom:18px;align-items:flex-start;">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                <div>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <form action="{{ url('/login') }}" method="POST" class="login-form">
            @csrf

            <div class="login-field">
                <label for="email">Email</label>
                <input class="login-input"
                       id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       placeholder="nama@posyandu.id"
                       autocomplete="username"
                       required
                       autofocus>
            </div>

            <div class="login-field">
                <label for="password">Kata Sandi</label>
                <div class="login-input-wrap">
                    <input class="login-input has-toggle"
                           id="password"
                           name="password"
                           type="password"
                           placeholder="Masukkan kata sandi"
                           autocomplete="current-password"
                           required>
                    <button type="button"
                            id="mbg-password-toggle"
                            class="login-eye"
                            tabindex="-1"
                            aria-label="Tampilkan kata sandi">
                        <svg id="mbg-eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg id="mbg-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                    </button>
                </div>
            </div>

            <label class="login-remember">
                <input name="remember" type="checkbox" value="1">
                <span>Ingat saya</span>
            </label>

            <button class="lookup-submit" type="submit" style="width:100%;">Masuk Petugas</button>
        </form>

        <div class="login-divider"></div>

        <a href="{{ route('portal.index') }}" class="portal-btn-outline" style="width:100%;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            Kembali ke Halaman Utama Portal
        </a>

        <div class="login-foot">
            Posyandu Desa Alastengah &middot; Program Makan Bergizi Gratis
        </div>
    </div>
</main>

<script>
    (function () {
        var toggle = document.getElementById('mbg-password-toggle');
        var input = document.getElementById('password');
        var eyeOpen = document.getElementById('mbg-eye-open');
        var eyeOff = document.getElementById('mbg-eye-off');
        if (!toggle || !input) return;

        toggle.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            if (eyeOpen) eyeOpen.style.display = show ? 'none' : '';
            if (eyeOff) eyeOff.style.display = show ? '' : 'none';
            toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    })();
</script>
@include('partials.network-guard')
</body>
</html>
