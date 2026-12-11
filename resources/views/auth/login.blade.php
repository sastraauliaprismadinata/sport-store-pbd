<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SUS Store</title>

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/finalisasi.css') }}">
</head>

<body class="sus-login-page">
    <main class="sus-login-shell">

        {{-- Panel kiri --}}
        <section class="sus-login-branding">
            <div class="sus-login-brand-overlay"></div>


            <div class="sus-login-brand-top">
                <div class="sus-login-topbar-brand">

                    {{-- Logo simbol --}}
                    <div class="sus-login-logo-icon">
                        <img src="{{ asset('images/logo-sus.png') }}" alt="Logo SUS Store" class="sus-login-top-symbol">
                    </div>

                    {{-- Tulisan SUS Store --}}
                    <div class="sus-login-logo-text">
                        <img src="{{ asset('images/logo-teks-sus.png') }}" alt="SUS Store"
                            class="sus-login-top-wordmark">
                    </div>

                </div>
            </div>


            <div class="sus-login-brand-content">
                <span class="sus-login-kicker">SPORT EQUIPMENT MANAGEMENT</span>

                <h1>
                    MOVE FORWARD.
                    <span>STAY AHEAD.</span>
                </h1>

                <div class="sus-login-brand-divider"></div>

                <div class="sus-login-brand-footer">
                    <span>MANAGE.</span>
                    <span>TRACK.</span>
                    <span>GROW.</span>
                </div>
            </div>
        </section>

        {{-- Panel kanan --}}
        <section class="sus-login-form-side">
            <div class="sus-login-form-container">

                <div class="sus-login-heading">
                    <span class="sus-login-eyebrow">ACCOUNT ACCESS</span>
                    <h2>WELCOME BACK.</h2>
                    <p>
                        Masukkan username dan password untuk mengakses SUS Store.
                    </p>
                </div>

                @if (session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-error">
                        {{ session('error') }}
                    </div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST" class="sus-login-form">
                    @csrf

                    <div class="sus-login-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}"
                            placeholder="Masukkan username" autocomplete="username" required autofocus>
                        @error('username')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sus-login-field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Masukkan password"
                            autocomplete="current-password" required>
                        @error('password')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="sus-login-submit">
                        LOGIN
                    </button>
                </form>

                <div class="sus-login-bottom">
                    <span>SUS STORE MANAGEMENT SYSTEM</span>
                </div>
            </div>
        </section>

    </main>
</body>

</html>
