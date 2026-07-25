<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->input('month', now()->month);
        $year  = $request->input('year', now()->year);

        $daysInMonth = Carbon::createFromDate($year, $month)->daysInMonth;

        // Daily counts
        $dailyLogs = EntryRecord::selectRaw('DAY(entry_date) as day, COUNT(*) as total')
            ->whereYear('entry_date', $year)
            ->whereMonth('entry_date', $month)
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        // Fill in missing days with zero
        $dailyLogs = collect(range(1, $daysInMonth))->map(function ($day) use ($dailyLogs) {
            $found = $dailyLogs->firstWhere('day', $day);
            return (object) ['day' => $day, 'total' => $found ? $found->total : 0];
        });

        // Stat cards (from full month data before pagination)
        $totalVehicles = $dailyLogs->sum('total');
        $averageDaily  = $daysInMonth > 0 ? round($totalVehicles / $daysInMonth, 1) : 0;

        // Paginate daily logs (10 per page)
        $perPage = 10;
        $currentPage = $request->input('page', 1);
        $dailyLogs = new LengthAwarePaginator(
            $dailyLogs->forPage($currentPage, $perPage),
            $dailyLogs->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Vehicle type distribution for pie chart
        $typeCounts = EntryRecord::whereYear('entry_date', $year)
            ->whereMonth('entry_date', $month)
            ->selectRaw('vehicle_type, COUNT(*) as count')
            ->groupBy('vehicle_type')
            ->pluck('count', 'vehicle_type');

        $motorcyclePct = $totalVehicles > 0 ? round(($typeCounts['Motorcycle'] ?? 0) / $totalVehicles * 100) : 0;
        $carPct        = $totalVehicles > 0 ? round(($typeCounts['Car'] ?? 0) / $totalVehicles * 100) : 0;
        $tricyclePct   = $totalVehicles > 0 ? round(($typeCounts['Tricycle'] ?? 0) / $totalVehicles * 100) : 0;

        $monthName = Carbon::createFromDate($year, $month)->format('F');

        return view('auth.admin_dashboard', compact(
            'dailyLogs', 'totalVehicles', 'daysInMonth', 'averageDaily',
            'month', 'year', 'monthName',
            'motorcyclePct', 'carPct', 'tricyclePct'
        ));
    }
}
