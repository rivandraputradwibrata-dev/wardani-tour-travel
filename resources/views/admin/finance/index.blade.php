@extends('layouts.admin')

@section('title', 'Laporan Keuangan')
@section('topbar-title', 'Laporan Keuangan')
@section('topbar-desc', 'Pantau revenue, biaya, dan performa finansial Wardani.')

@section('content')

@php
    $deltaBookings = $curMonthSummary['totalBookings'] - $prevMonthSummary['totalBookings'];
    $deltaRevenue  = $curMonthSummary['paidRevenue']   - $prevMonthSummary['paidRevenue'];

    if ($from !== '' && $to !== '') {
        $periodText = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $from)->format('d M Y')
                    . ' – ' . \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $to)->format('d M Y');
    } elseif ($from !== '') {
        $periodText = 'Sejak ' . \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $from)->format('d M Y');
    } elseif ($to !== '') {
        $periodText = 'Sampai ' . \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $to)->format('d M Y');
    } else {
        $periodText = 'Semua periode';
    }
    if ($statusFilter !== '') {
        $periodText .= ' · ' . (\App\Models\Booking::statusLabels()[$statusFilter] ?? $statusFilter);
    }
    $periodLabel = $periodText;
@endphp

{{-- Filter + Export --}}
<div class="admin-card" data-reveal>
    <div class="card-head">
        <h2>Filter</h2>
        <a class="btn btn-gold btn-sm"
           href="{{ route('admin.finance.export', array_filter([
                'from'   => $from ?: null,
                'to'    => $to   ?: null,
                'status'=> $statusFilter ?: null,
            ])) }}">
            Export PDF
        </a>
    </div>

    <form method="get" action="{{ route('admin.finance') }}">
        <div class="finance-filter">
            <div class="finance-filter-grid">
                <div class="filter-field">
                    <label class="filter-label" for="finance-from">Periode dari</label>
                    <input type="date" id="finance-from" name="from" value="{{ $from }}" class="filter-input">
                </div>
                <div class="filter-field">
                    <label class="filter-label" for="finance-to">Periode sampai</label>
                    <input type="date" id="finance-to" name="to" value="{{ $to }}" class="filter-input">
                </div>
                <div class="filter-field">
                    <label class="filter-label" for="finance-status">Status</label>
                    <select id="finance-status" name="status" class="filter-input filter-select">
                        <option value="">Semua status</option>
                        @foreach(\App\Models\Booking::statusLabels() as $key => $label)
                            <option value="{{ $key }}" {{ $statusFilter === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="finance-filter-foot">
                <p class="finance-filter-info">
                    Periode aktif: <strong>{{ $periodLabel }}</strong>
                    &nbsp;·&nbsp; Dicetak: {{ now()->format('d M Y · H:i') }} WIB
                </p>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-ink filter-btn">Terapkan</button>
                    <a class="btn btn-ghost-light filter-btn" href="{{ route('admin.finance') }}">Reset</a>
                </div>
            </div>
        </div>
    </form>
</div>

{{-- KPI --}}
<div class="kpi-row">
    <div class="kpi-card is-green">
        <div class="kpi-icon">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 6v12M9 9h5.5a2.5 2.5 0 010 5H9h6"/></svg>
        </div>
        <div class="kpi-label">Revenue Lunas</div>
        <div class="kpi-value">{{ format_rupiah($summary['paidRevenue']) }}</div>
        <div class="kpi-sub">
            @if($deltaRevenue > 0)
                <span style="color:#10b981;">+{{ format_rupiah($deltaRevenue) }}</span> vs bulan lalu
            @elseif($deltaRevenue < 0)
                <span style="color:#ef4444;">{{ format_rupiah($deltaRevenue) }}</span> vs bulan lalu
            @else
                sejajar bulan lalu
            @endif
        </div>
    </div>

    <div class="kpi-card is-blue">
        <div class="kpi-icon">
            <svg viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1.5"/><circle cx="4" cy="12" r="1.5"/><circle cx="4" cy="18" r="1.5"/></svg>
        </div>
        <div class="kpi-label">Total Pemesanan</div>
        <div class="kpi-value">{{ $summary['totalBookings'] }}</div>
        <div class="kpi-sub">
            @if($deltaBookings > 0)
                <span style="color:#10b981;">+{{ $deltaBookings }}</span> vs bulan lalu
            @elseif($deltaBookings < 0)
                <span style="color:#ef4444;">{{ $deltaBookings }}</span> vs bulan lalu
            @else
                sejajar bulan lalu
            @endif
        </div>
    </div>

    <div class="kpi-card is-purple">
        <div class="kpi-icon">
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
        </div>
        <div class="kpi-label">Pax Terjual</div>
        <div class="kpi-value">{{ $summary['paidPax'] }}</div>
        <div class="kpi-sub">Dari Pemesanan lunas</div>
    </div>

    <div class="kpi-card is-amber">
        <div class="kpi-icon">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
        </div>
        <div class="kpi-label">Rerata / Pemesanan</div>
        <div class="kpi-value">{{ format_rupiah($summary['avgTicket']) }}</div>
        <div class="kpi-sub">Nilai per transaksi lunas</div>
    </div>
</div>

{{-- Distribusi + Trend --}}
<div class="admin-grid admin-grid--chart" style="margin-top:14px;">
    <div class="admin-card" data-reveal>
        <div class="card-head"><h2>Tren 6 Bulan Terakhir</h2><span class="muted small">Volume dan revenue per bulan</span></div>
        <div class="trend-chart">
            @foreach($trend as $m)
                <div class="trend-col">
                    <div class="trend-bar-wrap">
                        <div class="trend-bar" style="height:{{ $m['pct'] }}%;min-height:4px;"></div>
                    </div>
                    <div class="trend-num">{{ $m['cnt'] }}</div>
                    <div class="trend-label">{{ $m['label'] }}</div>
                    <div class="trend-rev muted small">Rev: {{ format_rupiah($m['revenue']) }}</div>
                </div>
            @endforeach
        </div>

        <p class="muted small" style="margin-top:16px;">
            Rasio pembatalan: <strong style="color:{{ $summary['cancelRate'] >= 20 ? '#ef4444' : '#166534'; }}">{{ $summary['cancelRate'] }}%</strong>
            @if($summary['largestBooking'])
                &nbsp;·&nbsp; Pemesanan terbesar: <strong style="color:var(--a-ink);">{{ format_rupiah($summary['largestBooking']) }}</strong>
            @endif
        </p>
    </div>

    <div class="admin-card dist-card">
        <div class="card-head"><h2>Distribusi Status</h2></div>
        <div class="dist-list">
            @foreach([
                ['menunggu_konfirmasi', '#3b82f6', 'Menunggu Konfirmasi'],
                ['konfirmasi',          '#f97316', 'Sedang Konfirmasi'],
                ['lunas',               '#10b981', 'Lunas'],
                ['dibatalkan',          '#ef4444', 'Dibatalkan'],
            ] as [$key, $color, $label])
                <div class="dist-row">
                    <span class="dist-label"><span class="dot" style="background:{{ $color }};"></span> {{ $label }}</span>
                    <span class="dist-num" style="color:{{ $color }};">{{ $summary['dist'][$key] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Booking terbaru (kiri) + top paket (kanan) --}}
<div class="admin-grid admin-grid--top" style="margin-top:14px;">
    <div class="admin-card" data-reveal>
        <div class="card-head">
            <h2>Pemesanan Terbaru</h2>
            <span class="muted small">{{ $bookings->count() }} baris</span>
        </div>
        @if($bookings->isEmpty())
            <p class="muted">Tidak ada Pemesanan pada filter ini.</p>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Kode</th><th>Paket</th><th>Tanggal</th><th>Status</th><th style="text-align:right;">Total</th></tr></thead>
                    <tbody>
                        @foreach($bookings->take(10) as $row)
                            <tr>
                                <td><a class="text-link" href="{{ route('admin.bookings.show', $row->code) }}">{{ $row->code }}</a></td>
                                <td>{{ $row->package_name }}</td>
                                <td class="muted small">{{ $row->date->format('d M Y') }}</td>
                                <td><span class="status-badge status-{{ $row->effectiveStatus() }}">{{ $row->statusLabel() }}</span></td>
                                <td style="text-align:right;">{{ format_rupiah($row->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="admin-card" data-reveal>
        <div class="card-head"><h2>Paket Terlaris</h2></div>
        @if(empty($topPacks))
            <p class="muted">Belum ada data pada filter ini.</p>
        @else
            <div class="table-wrap">
                <table class="admin-table table-top">
                    <thead><tr><th>#</th><th>Paket</th><th>Pemesanan</th><th>Pax</th><th>Revenue</th></tr></thead>
                    <tbody>
                        @foreach($topPacks as $i => $p)
                            <tr>
                                <td class="muted">{{ $i + 1 }}</td>
                                <td><strong>{{ $p['name'] }}</strong></td>
                                <td>{{ $p['cnt'] }}</td>
                                <td>{{ $p['pax'] }}</td>
                                <td>{{ format_rupiah($p['rev']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@endsection
