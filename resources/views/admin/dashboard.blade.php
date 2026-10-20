<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard – Douyin Downloader</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=200">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: var(--bg); }
        .admin-header {
            background: var(--surface); border-bottom: 1px solid var(--border);
            padding: 16px 24px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
        }
        .admin-brand { display: flex; align-items: center; gap: 10px; font-weight: 800; color: var(--text); text-decoration: none; }
        .admin-brand-logo { width: 30px; height: 30px; border-radius: 8px; background: linear-gradient(135deg, var(--brand-500), var(--accent-500)); display: inline-grid; place-items: center; color: #fff; font-size: 15px; }
        .admin-logout { background: var(--surface-2); border: 1px solid var(--border); color: var(--text); padding: 8px 14px; border-radius: 10px; font-weight: 500; font-size: 0.9rem; cursor: pointer; font-family: inherit; }
        .admin-logout:hover { background: var(--border); }
        .admin-main { max-width: 1100px; margin: 0 auto; padding: 32px 24px; }
        h1 { font-size: 1.6rem; margin: 0 0 6px; }
        .admin-sub { color: var(--text-muted); font-size: 0.93rem; margin: 0 0 28px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 32px; }
        .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px; }
        .stat-label { font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.06em; color: var(--text-muted); font-weight: 700; margin: 0 0 8px; }
        .stat-value { font-size: 2rem; font-weight: 800; margin: 0; color: var(--text); letter-spacing: -0.02em; }
        
        .charts-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 32px; }
        .chart-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; }
        .chart-card h3 { font-size: 1rem; margin: 0 0 16px; }
        .chart-wrap { position: relative; height: 250px; }
        
        .btn-settings {
            display: inline-flex; align-items: center; gap: 8px;
            background: linear-gradient(135deg, var(--brand-500), var(--accent-500));
            color: #fff; text-decoration: none; padding: 12px 24px;
            border-radius: var(--radius); font-weight: 600; font-size: 1rem;
            box-shadow: 0 8px 20px -8px rgba(124, 58, 237, .6);
            transition: transform 180ms ease;
        }
        .btn-settings:hover { transform: translateY(-1px); color: #fff; }
        
        @media (max-width: 768px) {
            .charts-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <a href="{{ route('admin.dashboard') }}" class="admin-brand">
            <span class="admin-brand-logo"><i class="bi bi-download"></i></span>
            <span>Admin Dashboard</span>
        </a>
        <form method="POST" action="{{ route('admin.logout') }}" style="margin:0;">
            @csrf
            <button type="submit" class="admin-logout">
                <i class="bi bi-box-arrow-right"></i> Sign out
            </button>
        </form>
    </header>

    <main class="admin-main">
        <h1>Welcome, {{ auth()->user()->name }}</h1>
        <p class="admin-sub">Here is what's happening on your site today.</p>

        <div class="stats-grid">
            <div class="stat-card">
                <p class="stat-label">Total requests</p>
                <p class="stat-value">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Successful</p>
                <p class="stat-value">{{ number_format($stats['success']) }}</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Failed</p>
                <p class="stat-value">{{ number_format($stats['failed']) }}</p>
            </div>
            <div class="stat-card">
                <p class="stat-label">Today</p>
                <p class="stat-value">{{ number_format($stats['today']) }}</p>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <h3>Requests (Last 7 Days)</h3>
                <div class="chart-wrap">
                    <canvas id="requestsChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>Quality Distribution</h3>
                <div class="chart-wrap">
                    <canvas id="qualityChart"></canvas>
                </div>
            </div>
        </div>

        <!-- The single, correct Site Settings button -->
        <a href="{{ route('admin.settings') }}" class="btn-settings">
            <i class="bi bi-gear"></i> Site Settings
        </a>
    </main>

    <script>
        const labels = @json($chartLabels);
        const dataPoints = @json($chartData);
        const qualityData = @json($qualityCounts);

        // Line Chart
        new Chart(document.getElementById('requestsChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Requests',
                    data: dataPoints,
                    borderColor: '#7c3aed',
                    backgroundColor: 'rgba(124, 58, 237, 0.1)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true,
                    pointBackgroundColor: '#ec4899',
                    pointBorderColor: '#fff',
                    pointRadius: 4,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } }, x: { grid: { display: false } } }
            }
        });

        // Doughnut Chart
        const hasQualityData = Object.keys(qualityData).length > 0;
        const qLabels = hasQualityData ? Object.keys(qualityData).map(k => k.toUpperCase()) : ['No Data'];
        const qValues = hasQualityData ? Object.values(qualityData) : [1];
        const qColors = hasQualityData ? ['#7c3aed', '#ec4899', '#10b981', '#f59e0b'] : ['#e5e7eb'];

        new Chart(document.getElementById('qualityChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: qLabels,
                datasets: [{
                    data: qValues,
                    backgroundColor: qColors,
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '70%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 20, font: { family: 'Inter' } } } }
            }
        });
    </script>
</body>
</html>