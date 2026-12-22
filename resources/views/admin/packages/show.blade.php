@extends('layouts.admin')

@section('title', $item->name . ' - Detail')
@section('topbar-title', $item->name)
@section('topbar-desc', 'Detail paket dan kelola isinya.')

@section('content')
<div class="admin-card" data-reveal>
    <div class="card-head">
        <div>
            <span class="chip chip-light">{{ $item->level }}</span>
            <h2>{{ $item->name }}</h2>
        </div>
        <div class="card-actions">
            <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.packages.edit', $item) }}">Edit</a>
            <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.packages.index') }}">← Kembali</a>
        </div>
    </div>

    <div class="pkg-info-grid">
        <div class="pkg-info-item"><span class="label">Harga / orang</span><strong>{{ format_rupiah($item->price) }}</strong></div>
        <div class="pkg-info-item"><span class="label">Durasi</span><strong>{{ $item->days }}</strong></div>
        <div class="pkg-info-item"><span class="label">Keterangan pax</span><strong>{{ $item->people }}</strong></div>
        <div class="pkg-info-item"><span class="label">Kapasitas maks</span><strong>{{ $item->max_pax }} orang</strong></div>
    </div>

    <div class="form-section">
        <p class="form-section-label">Fasilitas / includes</p>
        <ul class="pkg-includes">
            @forelse($item->includes as $inc)
                <li>{{ $inc }}</li>
            @empty
                <li class="muted">Belum ada</li>
            @endforelse
        </ul>
    </div>
</div>

<div class="admin-card" data-reveal>
    <div class="card-head"><h2>Wilayah</h2></div>
    <p class="muted">
        @if($item->region)
            Paket ini masuk ke wilayah <strong>{{ $item->region->label }}</strong>.
        @else
            Paket ini belum ditugaskan ke wilayah mana pun. 
        @endif
    </p>
</div>
@endsection
