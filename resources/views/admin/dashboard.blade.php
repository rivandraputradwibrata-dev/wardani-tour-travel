@extends('layouts.admin')

@section('title', 'Ringkasan')
@section('topbar-title', 'Dashboard')
@section('topbar-desc', 'Ringkasan aktivitas dan metrik terbaru Wardani Tour Travel.')

@section('content')

{{-- Notifikasi real-time --}}
<div id="notifBanner" style="display:none;" class="notif-banner" data-recent-id="{{ $recent ?? '' }}">
    <div class="notif-banner-inner">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
            <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
        </svg>
        <div>
            <strong id="notifBannerTitle">Pemesanan baru menunggu konfirmasi</strong>
            <span id="notifBannerDetail" class="notif-banner-detail"></span>
        </div>
        <a class="btn btn-gold btn-sm" href="{{ route('admin.bookings') }}">Lihat →</a>
    </div>
</div>

{{-- KPI Row --}}
<div class="kpi-row">
    <div class="kpi-card is-blue" data-reveal="up" data-reveal-delay="1">
        <div class="kpi-icon">
            <svg viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1.5"/><circle cx="4" cy="12" r="1.5"/><circle cx="4" cy="18" r="1.5"/></svg>
        </div>
        <div class="kpi-label">Total Pemesanan</div>
        <div class="kpi-value">{{ $kpi['totalBookings'] }}</div>
        <div class="kpi-sub">Semua Pemesanan tercatat</div>
    </div>

    <div class="kpi-card is-amber" data-reveal="up" data-reveal-delay="2">
        <div class="kpi-icon">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
        </div>
        <div class="kpi-label">Menunggu</div>
        <div class="kpi-value">{{ $kpi['pendingCount'] }}</div>
        <div class="kpi-sub">Perlu tindak lanjut</div>
    </div>

    <div class="kpi-card is-green" data-reveal="up" data-reveal-delay="3">
        <div class="kpi-icon">
            <svg viewBox="0 0 24 24"><polyline points="4 12 10 18 20 6"/></svg>
        </div>
        <div class="kpi-label">Lunas</div>
        <div class="kpi-value">{{ $kpi['activeCount'] }}</div>
        <div class="kpi-sub">Pemesanan yang sudah lunas</div>
    </div>

    <div class="kpi-card is-purple" data-reveal="up" data-reveal-delay="4">
        <div class="kpi-icon">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 6v12M9 9h5.5a2.5 2.5 0 010 5H9h6"/></svg>
        </div>
        <div class="kpi-label">Revenue</div>
        <div class="kpi-value">{{ format_rupiah($kpi['revenue']) }}</div>
        <div class="kpi-sub">Dari Pemesanan yang lunas</div>
    </div>
</div>

{{-- Distribusi Status --}}
<div class="admin-card" data-reveal="up">
    <div class="card-head"><h2>Distribusi Status</h2></div>
    <div class="stat-grid-3">
        <div class="stat-mini">
            <span class="num" style="color:#3b82f6;">{{ $statusCounts['menunggu_konfirmasi'] ?? 0 }}</span>
            <span class="lbl"><span class="dot" style="background:#3b82f6;"></span> Menunggu Konfirmasi</span>
        </div>
        <div class="stat-mini">
            <span class="num" style="color:#f97316;">{{ $statusCounts['konfirmasi'] ?? 0 }}</span>
            <span class="lbl"><span class="dot" style="background:#f97316;"></span> Sedang Konfirmasi</span>
        </div>
        <div class="stat-mini">
            <span class="num" style="color:#10b981;">{{ $statusCounts['lunas'] ?? 0 }}</span>
            <span class="lbl"><span class="dot" style="background:#10b981;"></span> Lunas</span>
        </div>
    </div>
</div>

{{-- Booking Terbaru --}}
<div class="admin-card" data-reveal="up">
    <div class="card-head">
        <h2>Pemesanan Terbaru</h2>
        <a class="text-link" href="{{ route('admin.bookings') }}">Lihat semua →</a>
    </div>

    @if($bookings->isEmpty())
        <div class="empty-state">
            <p class="muted">Belum ada Pemesanan. Customer memesan dari halaman <a class="text-link" href="{{ route('paket') }}" target="_blank">paket</a>.</p>
        </div>
    @else
        <div class="mini-list">
            @foreach($bookings as $row)
                <a class="mini-row" href="{{ route('admin.bookings.show', $row->code) }}">
                    <div class="mini-row-info">
                        <strong>{{ $row->code }}</strong>
                        <span class="muted small" style="display:block; margin-top:.15rem;">{{ $row->nama }} · {{ $row->package_name }}</span>
                    </div>
                    <span class="status-badge status-{{ $row->effectiveStatus() }}">{{ $row->statusLabel() }}</span>
                    <span class="muted small">{{ $row->created_at->diffForHumans() }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>

{{-- Trend Booking 3 Bulan Terakhir --}}
<div class="admin-card" data-reveal="up">
    <div class="card-head">
        <h2>Tren Pemesanan</h2>
        <span class="muted small">6 bulan terakhir</span>
    </div>
    @if($months->isEmpty())
        <p class="muted">Belum ada data.</p>
    @else
        <div class="trend-chart">
            @foreach($months as $m)
                <div class="trend-col">
                    <div class="trend-bar-wrap">
                        <div class="trend-bar" style="height:{{ round($m['bookings'] / $maxBookings * 100) }}%;min-height:4px;"></div>
                    </div>
                    <div class="trend-num">{{ $m['bookings'] }}</div>
                    <div class="trend-label">{{ $m['label'] }}</div>
                    <div class="trend-rev muted small">Rev: {{ format_rupiah($m['revenue']) }}</div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Top Paket --}}
<div class="admin-card" data-reveal="up">
    <div class="card-head"><h2>Paket Terlaris</h2></div>
    @if($topPackages->isEmpty())
        <p class="muted">Belum ada Pemesanan.</p>
    @else
        <div class="table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th>#</th><th>Paket</th><th>Pemesanan</th><th>Revenue (lunas)</th>
            </tr></thead>
            <tbody>
                @foreach($topPackages as $i => $p)
                    <tr>
                        <td class="muted">{{ $i + 1 }}</td>
                        <td><strong>{{ $p->package_name }}</strong></td>
                        <td>{{ $p->cnt }}</td>
                        <td>{{ format_rupiah($p->rev) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
(function () {
    var badge     = document.getElementById('bookingBadge');
    var badgeNum  = document.getElementById('bookingBadgeCount');
    var banner    = document.getElementById('notifBanner');
    var bannerTtl = document.getElementById('notifBannerTitle');
    var bannerDet = document.getElementById('notifBannerDetail');
    if (!banner) return;

    var lastPending = -1;

    function fetchNotifications() {
        fetch("{{ route('admin.notifications') }}", {
            headers: { 'Accept': 'application/json' }
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            // Badge sidebar
            if (badge) {
                if (data.pending > 0) {
                    badge.style.display = '';
                    badgeNum.textContent = data.pending;
                } else {
                    badge.style.display = 'none';
                }
            }

            // Banner dashboard
            if (data.hasChanges && data.pending > 0) {
                banner.style.display = '';
                bannerTtl.textContent = data.pending + ' Pemesanan menunggu konfirmasi';
                if (data.recent.length) {
                    var names = data.recent.slice(0, 3).map(function (b) {
                        return b.name + ' (' + b.label + ')';
                    }).join(', ');
                    bannerDet.textContent = 'Terakhir: ' + names;
                }
            } else {
                banner.style.display = 'none';
            }

            // Toast jika ada perubahan dari sebelumnya
            if (lastPending !== -1 && data.pending > lastPending) {
                showNewBookingToast(data.pending - lastPending);
            }
            lastPending = data.pending;
        })
        .catch(function () {});
    }

    var toast = null;
    function showNewBookingToast(count) {
        if (toast) toast.remove();
        toast = document.createElement('div');
        toast.className = 'notif-toast';
        toast.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>' +
            '<span>' + count + ' Pemesanan baru masuk</span>';
        document.body.appendChild(toast);
        setTimeout(function () { if (toast) toast.remove(); }, 5000);
    }

    fetchNotifications();
    setInterval(fetchNotifications, 30000);
})();
</script>
@endpush
