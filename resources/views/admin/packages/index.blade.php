@extends('layouts.admin')

@section('title', 'Paket')
@section('topbar-title', 'Paket')
@section('topbar-desc', 'Kelola paket perjalanan dan harga yang ditawarkan.')

@section('content')
<div class="admin-card" data-reveal>
    <div class="card-head">
        <span class="muted small">{{ $list->count() }} paket</span>
        <input type="text" id="adminSearch" placeholder="Cari paket…">
        <a class="btn btn-gold btn-sm" href="{{ route('admin.packages.create') }}">+ Tambah</a>
    </div>
    @if($list->isEmpty())
        <p class="muted">Belum ada paket.</p>
    @else
        <div class="table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th>Nama</th><th>Level</th><th>Harga</th><th>Durasi</th>
                <th>Kapasitas</th><th></th>
            </tr></thead>
            <tbody>
                @foreach($list as $p)
                    <tr>
                        <td><strong>{{ $p->name }}</strong><div class="muted small">{{ $p->slug }}</div></td>
                        <td><span class="chip chip-light">{{ $p->level }}</span></td>
                        <td>{{ format_rupiah($p->price) }} <span class="muted small">/ orang</span></td>
                        <td>{{ $p->days }} · {{ $p->people }}</td>
                        <td>{{ $p->max_pax }} orang</td>
                        <td class="row-actions">
                            <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.packages.show', $p) }}">Detail</a>
                            <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.packages.edit', $p) }}">Edit</a>
                            <form method="post" action="{{ route('admin.packages.destroy', $p) }}"
                                  data-confirm='{"title":"Hapus paket?","desc":"Paket {{ $p->name }} akan dihapus. Aksi ini tidak dapat dibatalkan."}'>
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm">Hapus</button>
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
