<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Error') – Douyin Downloader</title>
    <meta name="robots" content="noindex, nofollow">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=200">

    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: var(--bg);
        }
        .err-wrap {
            max-width: 520px;
            width: 100%;
            text-align: center;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 44px 32px;
            box-shadow: var(--shadow-lg);
        }
        .err-code {
            font-size: 5rem;
            font-weight: 800;
            line-height: 1;
            background: linear-gradient(135deg, var(--brand-500), var(--accent-500));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin: 0 0 8px;
            letter-spacing: -0.04em;
        }
        .err-title { font-size: 1.35rem; margin: 0 0 12px; }
        .err-msg   { color: var(--text-muted); margin: 0 0 24px; font-size: 0.95rem; }
        .err-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .err-brand {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--text); font-weight: 700; font-size: 0.9rem;
            text-decoration: none; margin-bottom: 20px;
        }
        .err-brand-logo {
            width: 28px; height: 28px; border-radius: 8px;
            background: linear-gradient(135deg, var(--brand-500), var(--accent-500));
            display: inline-grid; place-items: center; color: #fff; font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="err-wrap">
        <a href="{{ route('home') }}" class="err-brand">
            <span class="err-brand-logo"><i class="bi bi-download"></i></span>
            <span>Douyin Downloader</span>
        </a>

        <h1 class="err-code">@yield('code')</h1>
        <h2 class="err-title">@yield('title')</h2>
        <p class="err-msg">@yield('message')</p>

        <div class="err-actions">
            <a href="{{ route('home') }}" class="btn btn-primary">
                <i class="bi bi-house-door"></i> Back to Downloader
            </a>
            @yield('extra_action')
        </div>
    </div>
</body>
</html>