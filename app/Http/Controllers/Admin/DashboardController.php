<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntryRecord;
use App\Models\DeniedEntry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

// DASHBOARD CONTROLLER (Admin)
// The admin's home page — shows STATISTICS:
// how many vehicles entered each day in a month,
// the daily average, and the vehicle type distribution (pie chart).
class DashboardController extends Controller
{
    // Main page: get the selected month/year, compute the counts,
    // and pass them to the admin_dashboard view.
    public function index(Request $request)
    {
        // Selectable range: current year and the year before it.
        $latestYear   = (int) now()->year;
        $earliestYear = $latestYear - 1;

        $month = (int) $request->input('month', now()->month);
        $year  = (int) $request->input('year', $latestYear);

        // Ignore years outside the selectable range.
        if ($year > $latestYear || $year < $earliestYear) {
            $year  = $latestYear;
            $month = (int) now()->month;
        }

        // Don't allow selecting months that haven't happened yet
        if ($year === $latestYear && $month > (int) now()->month) {
            $month = (int) now()->month;
        }

        $daysInMonth = Carbon::createFromDate($year, $month)->daysInMonth;

        // Daily counts (student entries only — guest passes excluded)
        $dailyLogs = EntryRecord::excludeGuests()->whereYear('entry_date', $year)
            ->whereMonth('entry_date', $month)
            ->get(['entry_date'])
            ->groupBy(fn ($record) => (int) $record->entry_date->format('j'))
            ->map(fn ($records) => $records->count());

        // Fill in missing days with zero
        $dailyLogs = collect(range(1, $daysInMonth))->map(function ($day) use ($dailyLogs) {
            return (object) ['day' => $day, 'total' => $dailyLogs[$day] ?? 0];
        });

        // Stat cards (from full month data before pagination)
        $totalVehicles = $dailyLogs->sum('total');
        $averageDaily  = $daysInMonth > 0 ? round($totalVehicles / $daysInMonth, 1) : 0;

        // Keep the full month's daily counts for the chart before paginating.
        $dailyChartCounts = $dailyLogs->pluck('total')->values()->all();

        // The busiest day of the month — the one line a reader of the trend
        // chart wants without having to eyeball thirty-one bars.
        $peak = $dailyLogs->sortByDesc('total')->first();
        $peakDay   = $peak->day;
        $peakCount = (int) $peak->total;

        // Denied-scan breakdown for the month (complementary analytics).
        $deniedReasonCounts = DeniedEntry::whereYear('denied_at', $year)
            ->whereMonth('denied_at', $month)
            ->selectRaw('flag_reason, COUNT(*) as count')
            ->groupBy('flag_reason')
            ->pluck('count', 'flag_reason');
        $deniedTotal = (int) $deniedReasonCounts->sum();

        // Keep the full month as a collection for the calendar view.
        $firstDayOfWeek = (int) Carbon::createFromDate($year, $month, 1)->dayOfWeek;

        // Dress each day for the calendar: how busy it was (a four-step heat
        // tier measured against the month's busiest day, so a quiet month and
        // a busy one both read the same way), whether it falls on a weekend,
        // and whether it is today. Worked out here so the view is left with
        // plain markup and the tiers have exactly one definition.
        $activeDays = $dailyLogs->filter(fn ($log) => $log->total > 0)->count();

        $dailyLogs = $dailyLogs->map(function ($log) use ($firstDayOfWeek, $peakCount, $year, $month) {
            $share = $peakCount > 0 ? $log->total / $peakCount : 0;
            $log->heat = $log->total <= 0 ? 0 : ($share > 0.66 ? 3 : ($share > 0.33 ? 2 : 1));

            $dow = ($firstDayOfWeek + $log->day - 1) % 7;
            $log->weekend = $dow === 0 || $dow === 6;

            $log->isToday = (int) $year === (int) now()->year
                && (int) $month === (int) now()->month
                && (int) $log->day === (int) now()->day;

            return $log;
        });

        // Vehicle type distribution for pie chart (students only)
        $typeCounts = EntryRecord::excludeGuests()->whereYear('entry_date', $year)
            ->whereMonth('entry_date', $month)
            ->selectRaw('vehicle_type, COUNT(*) as count')
            ->groupBy('vehicle_type')
            ->pluck('count', 'vehicle_type');

        $motorcyclePct = $totalVehicles > 0 ? round(($typeCounts['Motorcycle'] ?? 0) / $totalVehicles * 100) : 0;
        $carPct        = $totalVehicles > 0 ? round(($typeCounts['Car'] ?? 0) / $totalVehicles * 100) : 0;
        $tricyclePct   = $totalVehicles > 0 ? round(($typeCounts['Tricycle'] ?? 0) / $totalVehicles * 100) : 0;
        $eBikePct      = $totalVehicles > 0 ? round(($typeCounts['E-Bike'] ?? 0) / $totalVehicles * 100) : 0;

        $monthName = Carbon::createFromDate($year, $month)->format('F');

        return view('auth.admin_dashboard', compact(
            'dailyLogs', 'totalVehicles', 'daysInMonth', 'averageDaily',
            'month', 'year', 'monthName',
            'motorcyclePct', 'carPct', 'tricyclePct', 'eBikePct',
            'dailyChartCounts', 'deniedReasonCounts', 'deniedTotal',
            'firstDayOfWeek', 'peakDay', 'peakCount', 'activeDays'
        ));
    }
}
