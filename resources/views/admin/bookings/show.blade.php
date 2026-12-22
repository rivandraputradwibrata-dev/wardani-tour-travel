@extends('layouts.admin')

@section('title', $booking->code)
@section('topbar-title', 'Pemesanan ' . $booking->code)
@section('topbar-desc', 'Detail lengkap dan tindakan untuk Pemesanan ini.')

@section('content')

@if (session('invoiceSent'))
@php $inv = session('invoiceSent') @endphp
<div id="invoiceToast" class="notif-toast notif-toast--invoice">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
    <span>Invoice <strong>{{ $inv['code'] }}</strong> dikirim ke <strong>{{ $inv['email'] }}</strong></span>
</div>
<script>
    setTimeout(function () {
        var t = document.getElementById('invoiceToast');
        if (t) t.remove();
    }, 6000);
</script>
@endif

<div class="booking-detail">

    {{-- Booking summary --}}
    <div class="admin-card booking-summary-card">
        <div class="booking-summary-head">
            <div>
                <p class="eyebrow-label">Pemesanan</p>
                <h2>{{ $booking->package_name }}</h2>
                <p class="muted small">{{ $booking->package_days }}</p>
            </div>
            <span class="status-badge status-{{ $booking->effectiveStatus() }}">{{ $booking->statusLabel() }}</span>
        </div>

        <div class="booking-fields">
            <div class="booking-field">
                <span>Kode</span>
                <strong>{{ $booking->code }}</strong>
            </div>
            <div class="booking-field">
                <span>Tanggal trip</span>
                <strong>{{ $booking->date->format('d M Y') }}</strong>
            </div>
            <div class="booking-field">
                <span>Pemesan</span>
                <strong>{{ $booking->nama }}</strong>
                <small class="muted">{{ $booking->email }} · {{ $booking->wa }}</small>
            </div>
            <div class="booking-field">
                <span>Traveler</span>
                <strong>{{ $booking->pax }} orang</strong>
            </div>
            <div class="booking-field">
                <span>Harga / orang</span>
                <strong>{{ format_rupiah($booking->price_per_pax) }}</strong>
            </div>
            <div class="booking-field">
                <span>Total</span>
                <strong>{{ format_rupiah($booking->total) }}</strong>
            </div>
        </div>

        @if($booking->catatan)
            <div class="booking-note">
                <span class="booking-note-label">Catatan</span>
                <p>{{ $booking->catatan }}</p>
            </div>
        @endif
    </div>

    {{-- Action column --}}
    <div class="booking-actions-col">

        <div class="admin-card" data-reveal>
            <div class="card-head">
                <h2>Ubah status</h2>
            </div>
            <form method="post" action="{{ route('admin.status') }}" id="status-form">
                @csrf
                <input type="hidden" name="code" value="{{ $booking->code }}">
                <div class="status-select-row">
                    <select name="status" id="status-select">
                        @foreach(\App\Models\Booking::statusLabels() as $key => $label)
                            <option value="{{ $key }}" {{ $booking->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-ink" type="submit" id="status-save-btn">Simpan</button>
                </div>
                <label class="status-note-label">
                    <span>Catatan (opsional - diisi saat dibatalkan)</span>
                    <textarea name="catatan" rows="3"
                              placeholder="Contoh: user batal via WA, belum lunas, H-10 dari tanggal trip">{{ old('catatan', $booking->catatan) }}</textarea>
                </label>
            </form>
            <script>
                document.getElementById('status-form').addEventListener('submit', function () {
                    var btn = document.getElementById('status-save-btn');
                    btn.disabled = true;
                    btn.textContent = 'Memproses…';
                    setTimeout(function () {
                        btn.disabled = false;
                        btn.textContent = 'Simpan';
                    }, 3000);
                });
            </script>
        </div>

        <div class="admin-card" data-reveal>
            <div class="card-head">
                <h2>Hubungi pemesan</h2>
            </div>
            <div class="wa-links">
                <a class="btn btn-gold btn-sm" target="_blank" href="{{ $bookingWa->link($booking) }}">WA otomatis</a>
                <a class="btn btn-ghost-light btn-sm" target="_blank"
                   href="https://wa.me/{{ wa_e164_id($booking->wa) }}">WA manual</a>
            </div>
        </div>

        <div class="admin-card" data-reveal>
            <a class="back-link" href="{{ route('admin.bookings') }}">
                <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                <span>Kembali ke daftar Pemesanan</span>
            </a>
        </div>

    </div>
</div>
@endsection
