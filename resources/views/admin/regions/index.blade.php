@extends('layouts.admin')

@section('title', 'Wilayah')
@section('topbar-title', 'Wilayah')
@section('topbar-desc', 'Kelola daftar wilayah / rute yang tersedia.')

@section('content')
<div class="admin-card" data-reveal>
    <div class="card-head">
        <input type="text" id="adminSearch" placeholder="Cari wilayah…">
        <a class="btn btn-gold btn-sm" href="{{ route('admin.regions.create') }}">+ Tambah</a>
    </div>

    @if($list->isEmpty())
        <p class="muted">Belum ada wilayah. Tambahkan di atas.</p>
    @else
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Wilayah</th>
                        <th>Paket</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($list as $r)
                        <tr>
                            <td><strong>{{ $r->label }}</strong><br><span class="muted small">{{ $r->slug }}</span></td>
                            <td>{{ $r->packages_count }}</td>
                            <td class="row-actions">
                                <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.regions.edit', $r) }}">Edit</a>
                                <form method="post" action="{{ route('admin.regions.destroy', $r) }}"
                                      data-confirm='{"title":"Hapus wilayah?","desc":"Wilayah {{ $r->label }} akan dihapus. Aksi ini tidak dapat dibatalkan."}'>
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
