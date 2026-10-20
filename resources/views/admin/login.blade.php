<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login – Douyin Downloader</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=200">
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 24px; }
        .login-card {
            max-width: 400px; width: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 40px 32px;
            box-shadow: var(--shadow-lg);
        }
        .login-brand { display: flex; align-items: center; gap: 10px; margin-bottom: 26px; justify-content: center; font-weight: 800; font-size: 1.1rem; }
        .login-brand-logo { width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, var(--brand-500), var(--accent-500)); display: inline-grid; place-items: center; color: #fff; font-size: 18px; }
        h1 { text-align: center; font-size: 1.4rem; margin: 0 0 8px; }
        .lead { text-align: center; color: var(--text-muted); font-size: 0.9rem; margin: 0 0 28px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text); margin-bottom: 6px; }
        input[type=email], input[type=password] {
            width: 100%; padding: 12px 14px;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            background: var(--surface-2);
            color: var(--text);
            font-size: 1rem;
            font-family: inherit;
            outline: none;
            transition: border-color 180ms ease, box-shadow 180ms ease;
        }
        input:focus { border-color: var(--brand-500); box-shadow: 0 0 0 4px rgba(124, 58, 237, .18); }
        .error { color: var(--danger); font-size: 0.85rem; margin-bottom: 14px; padding: 10px 12px; background: rgba(239, 68, 68, .08); border-radius: 10px; border: 1px solid rgba(239, 68, 68, .2); }
        .btn-submit {
            width: 100%; padding: 12px 20px;
            background: linear-gradient(135deg, var(--brand-500), var(--accent-500));
            color: #fff; border: none; border-radius: var(--radius);
            font-weight: 700; font-size: 1rem; cursor: pointer;
            transition: transform 180ms ease, box-shadow 180ms ease;
            font-family: inherit;
            box-shadow: 0 8px 20px -8px rgba(124, 58, 237, .6);
        }
        .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 12px 24px -8px rgba(124, 58, 237, .75); }
        .remember { display: flex; align-items: center; gap: 8px; margin: 12px 0 20px; font-size: 0.88rem; color: var(--text-muted); }
    </style>
</head>
<body>
    <form class="login-card" method="POST" action="{{ route('admin.login.post') }}">
        @csrf

        <div class="login-brand">
            <span class="login-brand-logo"><i class="bi bi-download"></i></span>
            <span>Douyin Downloader</span>
        </div>

        <h1>Admin sign in</h1>
        <p class="lead">Restricted area — administrator access only.</p>

        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>

        <label class="remember">
            <input type="checkbox" name="remember" value="1">
            Remember me
        </label>

        <button type="submit" class="btn-submit">Sign in</button>
    </form>
</body>
</html>