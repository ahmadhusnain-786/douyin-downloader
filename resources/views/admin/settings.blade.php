<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings – Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=200">
    <style>
        body { background: var(--bg); }
        .admin-header { background: var(--surface); border-bottom: 1px solid var(--border); padding: 16px 24px; display: flex; align-items: center; justify-content: space-between; }
        .admin-brand { display: flex; align-items: center; gap: 10px; font-weight: 800; color: var(--text); text-decoration: none; }
        .admin-brand-logo { width: 30px; height: 30px; border-radius: 8px; background: linear-gradient(135deg, var(--brand-500), var(--accent-500)); display: inline-grid; place-items: center; color: #fff; font-size: 15px; }
        .admin-main { max-width: 700px; margin: 40px auto; padding: 0 24px; }
        h1 { font-size: 1.6rem; margin: 0 0 24px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; }
        input[type="number"] { width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; background: var(--surface-2); color: var(--text); }
        .toggle-wrap { display: flex; align-items: center; gap: 10px; }
        .btn-save { background: var(--brand-500); color: #fff; padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .alert-success { background: rgba(16, 185, 129, .1); border: 1px solid rgba(16, 185, 129, .3); color: #047857; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; }
    </style>
</head>
<body>
    <header class="admin-header">
        <a href="{{ route('admin.dashboard') }}" class="admin-brand">
            <span class="admin-brand-logo"><i class="bi bi-download"></i></span>
            <span>Admin</span>
        </a>
        <a href="{{ route('admin.dashboard') }}" style="font-size: 0.9rem; color: var(--text-muted);">← Back to Dashboard</a>
    </header>

    <main class="admin-main">
        <h1>Site Settings</h1>

        @if(session('status'))
            <div class="alert-success">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" class="card">
            @csrf

            <div class="form-group">
                <label>Maintenance Mode</label>
                <div class="toggle-wrap">
                    <input type="checkbox" name="maintenance_mode" value="1" id="maintenance_mode" {{ $maintenance ? 'checked' : '' }}>
                    <label for="maintenance_mode" style="font-weight: normal; margin: 0;">Block all new resolve requests</label>
                </div>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 6px;">
                    When on, users will see "We're performing maintenance." on the homepage.
                </p>
            </div>

            <div class="form-group">
                <label for="rate_limit_resolve">Rate Limit (Requests / minute)</label>
                <input type="number" id="rate_limit_resolve" name="rate_limit_resolve" value="{{ $rateLimit }}" min="1" max="100">
            </div>

            <button type="submit" class="btn-save">Save Settings</button>
        </form>
    </main>
</body>
</html>