<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Package;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $bookings = Booking::latest('created_at')->take(8)->get();

        $pendingStatuses = \App\Models\Booking::pendingStatuses();
        $activeStatuses  = \App\Models\Booking::paidStatuses();

        $kpi = [
            'totalBookings' => Booking::count(),
            'pendingCount'  => Booking::whereIn('status', $pendingStatuses)->count(),
            'activeCount'   => Booking::whereIn('status', $activeStatuses)->count(),
            'revenue'       => Booking::whereIn('status', $activeStatuses)->sum('total') ?? 0,
        ];

        // Distribusi status
        $statusRows = Booking::select('status', DB::raw('COUNT(*) as cnt'))
            ->groupBy('status')->get();

        $statusCounts = ['menunggu_konfirmasi' => 0, 'konfirmasi' => 0, 'lunas' => 0];
        foreach ($statusRows as $row) {
            $eff = Booking::normalizeStatus($row->status) ?? 'menunggu_konfirmasi';
            if (array_key_exists($eff, $statusCounts)) {
                $statusCounts[$eff] += (int) $row->cnt;
            }
        }

        // Top 5 paket berdasarkan jumlah booking
        $topPackages = Booking::select('package_name', DB::raw('COUNT(*) as cnt'), DB::raw('SUM(total) as rev'))
            ->whereNotNull('package_name')
            ->groupBy('package_name')
            ->orderByDesc('cnt')
            ->take(5)
            ->get();

        // Trend 3 bulan terakhir: total booking & revenue per bulan
        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $d = now()->subMonthsNoOverflow($i);
            $monthLabel = $d->format('M');
            $monthKey   = $d->format('Ym');

            $mBookings = Booking::whereYear('created_at', $d->year)
                ->whereMonth('created_at', $d->month)
                ->count();
            $mRevenue  = Booking::whereYear('created_at', $d->year)
                ->whereMonth('created_at', $d->month)
                ->whereIn('status', $activeStatuses)
                ->sum('total') ?? 0;

            $months->push(['label' => $monthLabel, 'key' => $monthKey, 'bookings' => $mBookings, 'revenue' => $mRevenue]);
        }

        $maxBookings = $months->max('bookings') ?: 1;

        return view('admin.dashboard', compact(
            'bookings', 'kpi', 'statusCounts',
            'topPackages', 'months', 'maxBookings'
        ));
    }

    /** JSON endpoint untuk polling notifikasi — badge sidebar + alert dashboard. */
    public function notifications()
    {
        $pending = Booking::whereIn('status', Booking::pendingStatuses())->count();
        $active  = Booking::whereIn('status', Booking::paidStatuses())->count();

        $recent = Booking::latest('updated_at')
            ->whereIn('status', array_merge(Booking::pendingStatuses(), Booking::paidStatuses()))
            ->take(5)
            ->get()
            ->map(fn ($b) => [
                'code'   => $b->code,
                'name'   => $b->nama,
                'status' => $b->effectiveStatus(),
                'label'  => $b->statusLabel(),
                'time'   => $b->updated_at?->diffForHumans() ?? null,
                'url'    => route('admin.bookings.show', $b->code),
            ])
            ->values();

        return response()->json([
            'pending'     => $pending,
            'active'      => $active,
            'recent'      => $recent,
            'hasChanges'  => $pending > 0 || $recent->isNotEmpty(),
        ]);
    }
}
