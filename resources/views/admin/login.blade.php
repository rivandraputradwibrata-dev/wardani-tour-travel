<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Masuk admin · Wardani Tour Travel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset_v('assets/css/admin.css') }}">
</head>
<body class="admin-login-body">
    <div class="login-card">
        <div class="login-logo">
            <img src="{{ asset('assets/img/logo-wardani.png') }}" alt="Wardani Tour Travel">
            <small>Wardani Tour Travel</small>
        </div>

        <div class="login-head">
            <h1>Masuk Admin</h1>
            @if(session('status'))
                <p class="login-success" role="status">{{ session('status') }}</p>
            @endif
        </div>

        <form class="login-form" method="post" action="{{ route('admin.login.submit') }}">
            @csrf
            <label>
                <span>Nama pengguna</span>
                <input type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username" placeholder="Nama pengguna">
            </label>
            <label>
                <span>Kata sandi</span>
                <input type="password" name="password" required autocomplete="current-password" placeholder="Kata sandi">
            </label>
            @if($errors->any())
                <p class="login-alert" role="alert">{{ $errors->first() }}</p>
            @endif
            <button class="login-btn" type="submit">Masuk</button>
        </form>
    </div>
</body>
</html>
