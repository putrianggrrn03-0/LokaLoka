<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Lokaloka') · Every Local Product Has a Story</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/extra.css') }}?v=6">
</head>
<body class="auth-body">
<div class="auth-top">
    <x-back :href="route('home')" label="Kembali" />
    <a class="brand" href="{{ route('home') }}">
        <span class="logo-mark"><x-icon name="pin" :size="18" /></span><span>Loka<b>loka</b></span>
    </a>
</div>
@yield('content')
@stack('scripts')
</body>
</html>
