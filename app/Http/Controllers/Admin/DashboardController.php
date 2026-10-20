<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DownloadLog;
use App\Enums\DownloadStatus;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(): View
    {
        // 1. Basic Stats
        $total   = DownloadLog::count();
        $success = DownloadLog::where('status', DownloadStatus::SUCCESS)->count();
        $failed  = DownloadLog::where('status', DownloadStatus::FAILED)->count();
        $today   = DownloadLog::whereDate('created_at', today())->count();

        // 2. Requests per day (last 7 days)
        $chartLabels = [];
        $chartData   = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $chartLabels[] = $date->format('M d'); // e.g., "Oct 15"
            
            $count = DownloadLog::whereDate('created_at', $date)->count();
            $chartData[] = $count;
        }

        // 3. Quality distribution (ignoring nulls)
        $qualityCounts = DownloadLog::select('quality', DB::raw('count(*) as count'))
            ->whereNotNull('quality')
            ->groupBy('quality')
            ->pluck('count', 'quality')
            ->toArray();

        return view('admin.dashboard', [
            'stats' => [
                'total'   => $total,
                'success' => $success,
                'failed'  => $failed,
                'today'   => $today,
            ],
            'chartLabels'   => $chartLabels,
            'chartData'     => $chartData,
            'qualityCounts' => $qualityCounts,
        ]);
    }
}