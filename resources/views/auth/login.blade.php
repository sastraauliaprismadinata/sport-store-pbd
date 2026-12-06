<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | SUS Store</title>

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>

<body class="login-page">
    <section class="login-card">

        <div class="login-heading">
            <div class="brand-logo">S</div>
            <h1>SUS Store</h1>
            <p>Login untuk mengelola toko</p>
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

        <form action="{{ route('login.submit') }}" method="POST" class="login-form">
            @csrf

            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" autocomplete="username"
                required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>

            @error('username')
                <p class="field-error">{{ $message }}</p>
            @enderror

            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <button type="submit" class="login-button">
                Login
            </button>
        </form>

        {{-- Akun demo hanya ditampilkan di lingkungan lokal. --}}
        @if (app()->environment('local'))
            <div class="demo-section">
                <h2>Pilih Akun Demo</h2>
                <p>Klik role untuk mengisi form otomatis.</p>

                <div class="demo-account-grid">
                    <button type="button" class="demo-account" data-demo-username="Aditya" data-demo-password="dty123">
                        Owner
                    </button>

                    <button type="button" class="demo-account" data-demo-username="Bintang"
                        data-demo-password="bntng123">
                        Admin Pengadaan
                    </button>

                    <button type="button" class="demo-account" data-demo-username="Candra"
                        data-demo-password="cndr123">
                        Staff Gudang
                    </button>

                    <button type="button" class="demo-account" data-demo-username="Dimas" data-demo-password="dms123">
                        Admin Stok
                    </button>

                    <button type="button" class="demo-account" data-demo-username="Erlan" data-demo-password="rln123">
                        Kasir
                    </button>
                </div>
            </div>
        @endif

    </section>
</body>

</html>
