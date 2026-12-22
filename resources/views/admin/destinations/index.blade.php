@extends('layouts.admin')

@section('title', 'Destinasi')
@section('topbar-title', 'Destinasi')
@section('topbar-desc', 'Kelola daftar destinasi wisata yang ditampilkan di website.')

@section('content')
<div class="admin-card" data-reveal>
    <div class="card-head">
        <h2>{{ $list->count() }} destinasi</h2>
        <a class="btn btn-gold btn-sm" href="{{ route('admin.destinations.create') }}">+ Tambah</a>
    </div>
    @if($list->isEmpty())
        <p class="muted">Belum ada destinasi. Tambah yang pertama.</p>
    @else
        <div class="destination-list">
            @foreach($list as $d)
                <div class="destination-item">
                    <div class="destination-thumb">
                        <img src="{{ asset('assets/img/' . ($d->image ?: 'bali.jpg')) }}" alt="{{ $d->name }}"
                             onerror="this.src='{{ asset('assets/img/bali.jpg') }}'">
                    </div>
                    <div class="destination-info">
                        <div class="destination-title">
                            <strong>{{ $d->name }}</strong>
                            <span class="chip chip-light">{{ $d->tag }}</span>
                        </div>
                        <div class="destination-meta">
                            <span>{{ $d->region }}</span>
                            <span class="muted">·</span>
                            <span>{{ $d->days }} hari</span>
                            <span class="muted">·</span>
                            <span>{{ format_rupiah($d->price) }}</span>
                        </div>
                    </div>
                    <div class="destination-actions">
                        <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.destinations.edit', $d) }}">Edit</a>
                        <form method="post" action="{{ route('admin.destinations.destroy', $d) }}"
                              data-confirm='{"title":"Hapus destinasi?","desc":"Destinasi {{ $d->name }} akan dihapus. Aksi ini tidak dapat dibatalkan."}'>
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
