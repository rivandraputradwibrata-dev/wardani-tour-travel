@extends('layouts.admin')

@section('title', 'Pemesanan')
@section('topbar-title', 'Data Pemesanan')
@section('topbar-desc', 'Lihat, filter, dan kelola seluruh Pemesanan yang masuk.')

@section('content')
<div class="admin-card" data-reveal>
    <div class="card-head">
        <span class="muted small">{{ $bookings->count() }} Pemesanan</span>
        <div class="crud-head">
            <form class="booking-filter" method="get" action="{{ route('admin.bookings') }}">
                <input type="search" id="adminSearch" name="q" value="{{ $q }}"
                       placeholder="Cari Pemesanan, kode, nama, WA, paket…">
                @if(request()->boolean('search'))
                    <input type="hidden" name="search" value="1">
                @endif
                <select name="status" id="statusFilterSelect">
                    <option value="">Semua status</option>
                    @foreach(\App\Models\Booking::statusLabels() as $key => $label)
                        <option value="{{ $key }}" {{ $statusFilter === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
            <div class="crud-head-actions">
                <a class="btn btn-gold btn-sm"
                   href="{{ route('admin.bookings.export', array_filter(['q' => $q, 'status' => $statusFilter, 'search' => request()->boolean('search') ? '1' : null])) }}">
                    Download CSV
                </a>
            </div>
        </div>
    </div>

    @if($bookings->isEmpty())
        <p class="muted">Tidak ada Pemesanan yang cocok.</p>
    @else
        <div class="booking-list">
            @foreach($bookings as $row)
                <div class="booking-item" onclick="window.location.href='{{ route('admin.bookings.show', $row->code) }}'">
                    <div class="booking-item-info">
                        <div class="booking-item-head">
                            <span class="booking-code">{{ $row->code }}</span>
                            <span class="status-badge status-{{ $row->effectiveStatus() }}">{{ $row->statusLabel() }}</span>
                        </div>
                        <div class="booking-item-pkg">
                            <strong>{{ $row->package_name }}</strong>
                            <span class="muted small">{{ $row->pax }} org · {{ $row->package_days }}</span>
                        </div>
                        <div class="booking-item-meta">
                            <span>{{ $row->nama }}</span>
                            <span class="muted">·</span>
                            <span>{{ $row->date->format('d M Y') }}</span>
                            <span class="muted">·</span>
                            <span>{{ format_rupiah($row->total) }}</span>
                        </div>
                    </div>
                    <div class="booking-item-actions">
                        <span class="booking-hint">Lihat detail →</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="muted small booking-count">
            Menampilkan {{ $bookings->firstItem() ?? 0 }}–{{ $bookings->lastItem() ?? 0 }}
            dari {{ $bookings->total() }} Pemesanan.
        </div>
        @if(!$bookings->isEmpty())
            @php
                $currentPage = $bookings->currentPage();
                $lastPage    = $bookings->lastPage();
                $firstPage   = max(1, $currentPage - 2);
                $lastWindow  = min($lastPage, $currentPage + 2);
                $window      = range($firstPage, $lastWindow);
            @endphp
            <div class="pagination">
                @if($currentPage > 1)
                    <a href="{{ $bookings->previousPageUrl() }}">Prev</a>
                @else
                    <span class="disabled">Prev</span>
                @endif

                @if($firstPage > 2)
                    <a href="{{ $bookings->url(1) }}">1</a>
                    @if($firstPage > 3) <span class="ellipsis">…</span> @endif
                @endif

                @foreach($window as $page)
                    @if($page === $currentPage)
                        <span class="current">{{ $page }}</span>
                    @else
                        <a href="{{ $bookings->url($page) }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if($lastWindow < $lastPage - 1)
                    <span class="ellipsis">…</span>
                @endif
                @if($lastWindow < $lastPage)
                    <a href="{{ $bookings->url($lastPage) }}">{{ $lastPage }}</a>
                @endif

                @if($currentPage < $lastPage)
                    <a href="{{ $bookings->nextPageUrl() }}">Next</a>
                @else
                    <span class="disabled">Next</span>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection
