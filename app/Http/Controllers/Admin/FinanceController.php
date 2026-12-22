<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelPdf\Facades\Pdf;

class FinanceController extends Controller
{
    /** Rentang bulan yang dihitung untuk tren: 6 bulan terakhir. */
    private const TREND_MONTHS = 6;

    public function index(Request $request)
    {
        $from   = (string) $request->input('from', '');
        $to     = (string) $request->input('to', '');
        $status = (string) $request->input('status', '');

        // Rentang tanggal untuk filter manual
        $filterFrom = $from !== '' ? $this->parseDate($from, false) : null;
        $filterTo   = $to   !== '' ? $this->parseDate($to,   true)  : null;

        $query = $this->buildQuery($filterFrom, $filterTo, $status);

        $bookings = $query->orderByDesc('created_at')->get();
        $summary  = $this->computeSummary($bookings);

        // Bulan berjalan
        $now            = now();
        $curMonthStart  = $now->copy()->startOfMonth();
        $prevMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd   = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $curMonthBookings  = $bookings->filter(fn ($b) => $b->created_at->greaterThanOrEqualTo($curMonthStart));
        $prevMonthBookings = $bookings->filter(fn ($b) => $b->created_at->between($prevMonthStart, $prevMonthEnd));

        $curMonthSummary = $this->computeSummary($curMonthBookings);
        $prevMonthSummary = $this->computeSummary($prevMonthBookings);

        $trend      = $this->computeTrend($bookings);
        $topPacks   = $this->computeTopPackages($bookings, 5);

        return view('admin.finance.index', [
            'summary'         => $summary,
            'curMonthSummary' => $curMonthSummary,
            'prevMonthSummary'=> $prevMonthSummary,
            'trend'           => $trend,
            'topPacks'        => $topPacks,
            'bookings'        => $bookings,
            'from'            => $from,
            'to'             => $to,
            'statusFilter'   => $status,
        ]);
    }

    public function export(Request $request)
    {
        $from   = (string) $request->input('from', '');
        $to     = (string) $request->input('to', '');
        $status = (string) $request->input('status', '');

        $filterFrom = $from !== '' ? $this->parseDate($from, false) : null;
        $filterTo   = $to   !== '' ? $this->parseDate($to,   true)  : null;

        $query = $this->buildQuery($filterFrom, $filterTo, $status);

        $bookings = $query->orderByDesc('created_at')->get();
        $summary  = $this->computeSummary($bookings);

        $now            = now();
        $curMonthStart  = $now->copy()->startOfMonth();
        $prevMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd   = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $curMonthBookings  = $bookings->filter(fn ($b) => $b->created_at->greaterThanOrEqualTo($curMonthStart));
        $prevMonthBookings = $bookings->filter(fn ($b) => $b->created_at->between($prevMonthStart, $prevMonthEnd));

        $trend    = $this->computeTrend($bookings);
        $topPacks = $this->computeTopPackages($bookings, 5);

        $rangeLabel = $this->rangeLabel($filterFrom, $filterTo, $status);

        $pdf = Pdf::view('admin.finance.pdf', [
            'summary'        => $summary,
            'curMonthSummary'=> $this->computeSummary($curMonthBookings),
            'prevMonthSummary'=> $this->computeSummary($prevMonthBookings),
            'trend'          => $trend,
            'topPacks'       => $topPacks,
            'bookings'       => $bookings,
            'rangeLabel'     => $rangeLabel,
            'statusFilter'   => $status,
        ])
            ->name('laporan-keuangan-' . now()->format('Ymd_His'))
            ->dontCache()
            ->format('A4')
            ->landscape()
            ->margins(14, 14, 14, 14, 'mm')
            ->download();

        log_activity(
            'export_finance_report',
            'FinanceReport',
            $now->format('Ymd_His'),
            'Laporan keuangan di-export: ' . $rangeLabel
        );

        return $pdf->toResponse($request);
    }

    // ── Data aggregation ─────────────────────────────────────────────────────

    private function buildQuery(?Carbon $from, ?Carbon $to, string $status)
    {
        $query = Booking::query();

        if ($from !== null) {
            $query->where('created_at', '>=', $from);
        }
        if ($to !== null) {
            $query->where('created_at', '<=', $to);
        }

        if ($status !== '') {
            $statuses = [$status] + Booking::legacyStatusesFor($status);
            $query->whereIn('status', $statuses);
        }

        return $query;
    }

    /**
     * Semua metrik agregat untuk 1 set booking:
     * total, pax, revenue, pax terjual, distribusi status, rasio batalkan,
     * booking tertinggi, booking paling laris.
     */
    private function computeSummary(Collection $bookings): array
    {
        $all = $bookings->all();
        $n   = count($all);

        $totalRevenue      = (int) array_sum(array_map(fn ($b) => (int) $b->total, $all));
        $totalPaxSold     = (int) array_sum(array_map(fn ($b) => (int) $b->pax, $all));

        // Hanya booking lunas yang dihitung untuk revenue aktual
        $paidBookings     = $bookings->filter(fn ($b) => in_array($b->effectiveStatus(), Booking::paidStatuses(), true))->all();
        $paidRevenue      = (int) array_sum(array_map(fn ($b) => (int) $b->total, $paidBookings));
        $paidPax          = (int) array_sum(array_map(fn ($b) => (int) $b->pax, $paidBookings));

        // Distribusi status
        $dist = ['menunggu_konfirmasi' => 0, 'konfirmasi' => 0, 'lunas' => 0, 'dibatalkan' => 0];
        foreach ($all as $b) {
            $eff = Booking::normalizeStatus($b->status) ?? 'menunggu_konfirmasi';
            if (array_key_exists($eff, $dist)) {
                $dist[$eff] += 1;
            }
        }

        $cancelRate = $n > 0 ? round($dist['dibatalkan'] / $n * 100, 1) : 0.0;

        // Rerata nilai per booking (hanya yang lunas)
        $avgTicket   = $paidBookings ? (int) round($paidRevenue / count($paidBookings)) : 0;

        // Booking dengan total terbesar
        $largest = $n ? $bookings->max('total') : 0;

        // Paket paling laris
        $byPkg = $bookings
            ->filter(fn ($b) => $b->package_name)
            ->groupBy('package_name')
            ->map(function ($grp, $pkg) {
                return [
                    'name'  => $pkg,
                    'cnt'   => $grp->count(),
                    'rev'   => (int) $grp->sum('total'),
                ];
            })
            ->sortByDesc('rev');

        return [
            'totalBookings'   => $n,
            'totalRevenue'    => $totalRevenue,
            'paidRevenue'     => $paidRevenue,
            'totalPaxSold'    => $totalPaxSold,
            'paidPax'         => $paidPax,
            'avgTicket'       => $avgTicket,
            'cancelRate'      => $cancelRate,
            'dist'           => $dist,
            'largestBooking'  => $largest,
            'topPackage'      => $byPkg->first(),
        ];
    }

    private function computeTrend(Collection $bookings): array
    {
        $months = collect();
        for ($i = self::TREND_MONTHS - 1; $i >= 0; $i--) {
            $d = now()->subMonthsNoOverflow($i);
            $key = $d->format('Ym');

            $inMonth = $bookings->filter(fn ($b) => $b->created_at->format('Ym') === $key);
            $paid    = $inMonth->filter(fn ($b) => in_array($b->effectiveStatus(), Booking::paidStatuses(), true));

            $months->push([
                'label'   => $d->format('M'),
                'key'     => $key,
                'cnt'     => $inMonth->count(),
                'revenue' => (int) $paid->sum('total'),
            ]);
        }

        $max = $months->max('cnt') ?: 1;
        return $months->map(fn ($m) => [
            'label'   => $m['label'],
            'key'     => $m['key'],
            'cnt'     => $m['cnt'],
            'revenue' => $m['revenue'],
            'pct'     => round($m['cnt'] / $max * 100),
        ])->values()->all();
    }

    private function computeTopPackages(Collection $bookings, int $limit): array
    {
        return $bookings
            ->filter(fn ($b) => $b->package_name)
            ->groupBy('package_name')
            ->map(function ($grp, $pkg) {
                return [
                    'name'  => $pkg,
                    'cnt'   => $grp->count(),
                    'rev'   => (int) $grp->sum('total'),
                    'pax'   => (int) $grp->sum('pax'),
                ];
            })
            ->sortByDesc('rev')
            ->take($limit)
            ->values()
            ->all();
    }

    private function parseDate(string $raw, bool $endOfDay): ?Carbon
    {
        if ($raw === '') {
            return null;
        }
        $d = Carbon::createFromFormat('Y-m-d', $raw);
        if ($d === false) {
            return null;
        }
        return $endOfDay ? $d->endOfDay() : $d->startOfDay();
    }

    private function rangeLabel(?Carbon $from, ?Carbon $to, string $status): string
    {
        $parts = [];
        if ($from && $to) {
            $parts[] = $from->format('d M Y') . ' – ' . $to->format('d M Y');
        } elseif ($from) {
            $parts[] = 'Sejak ' . $from->format('d M Y');
        } elseif ($to) {
            $parts[] = 'Sampai ' . $to->format('d M Y');
        } else {
            $parts[] = 'Semua periode';
        }
        if ($status !== '') {
            $parts[] = Booking::statusLabels()[$status] ?? $status;
        }
        return implode(' · ', $parts);
    }
}
