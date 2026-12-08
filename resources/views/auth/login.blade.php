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

            <input type="text" name="username" id="username" placeholder="Masukkan username" autocomplete="username"
                required>

            <input type="password" name="password" id="password" placeholder="Masukkan password"
                autocomplete="current-password" required>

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
    </section>
</body>

</html>
