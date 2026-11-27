<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in — RESKYO CDRRMO</title>

    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/brand/favicon-16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/brand/apple-touch-icon-180.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="rk-login-body">
    <div class="rk-login-card">
        <div class="rk-login-brand">
            <img src="{{ asset('images/brand/reskyo-logo.svg') }}" alt="RESKYO" class="rk-login-mark">
            <h1 class="rk-login-title">RESKYO</h1>
        </div>
        <p class="rk-login-sub">CDRRMO Dashboard — restricted access</p>

        @if ($errors->any())
            <div class="rk-auth-errors">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="rk-field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" class="rk-input" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>

            <div class="rk-field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" class="rk-input" required autocomplete="current-password">
            </div>

            <label class="rk-field" style="flex-direction:row;align-items:center;gap:8px;margin-bottom:20px;">
                <input type="checkbox" name="remember">
                <span style="font-size:13px;text-transform:none;letter-spacing:0;">Remember me</span>
            </label>

            <button type="submit" class="rk-btn rk-btn-primary">Sign in</button>
        </form>

        <div class="rk-login-foot">
            Authorized CDRRMO personnel only.
        </div>
    </div>
</body>
</html>
