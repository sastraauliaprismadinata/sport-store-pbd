<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0249E1">

    <title>@yield('title', 'Dashboard') | SUS Store</title>

    {{-- Identitas SUS Store --}}
    <link rel="icon" type="image/png" href="{{ asset('images/logo-sus.png') }}">

    {{-- Font final: Barlow Condensed dan Roboto --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700;800&family=Roboto:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    {{-- CSS lama tetap dipakai; finalisasi menjadi lapisan override --}}
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/finalisasi.css') }}">

    <script src="{{ asset('js/app.js') }}" defer></script>
</head>

<body>
    @include('components.navbar')

    <main class="page-container" id="main-content">
        @include('components.alert')
        @yield('content')
    </main>
</body>

</html>
