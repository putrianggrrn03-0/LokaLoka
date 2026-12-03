<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · Lokaloka</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/extra.css') }}?v=4">
</head>
<body>
<div class="err-page">
    <div>
        <div class="code">@yield('code')</div>
        <h1 style="margin:.6rem 0 .4rem">@yield('heading')</h1>
        <p class="muted" style="max-width:32em;margin:0 auto 1.4rem">@yield('message')</p>
        <a class="btn" href="{{ url('/') }}">Kembali ke beranda</a>
    </div>
</div>
</body>
</html>
