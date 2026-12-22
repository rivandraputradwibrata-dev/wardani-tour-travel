@extends('layouts.admin')

@section('title', 'Layanan')
@section('topbar-title', 'Layanan')
@section('topbar-desc', 'Kelola jenis layanan yang tersedia untuk tiap paket.')

@section('content')
<div class="admin-card" data-reveal>
    <div class="card-head">
        <a class="btn btn-gold btn-sm" href="{{ route('admin.services.create') }}">+ Tambah</a>
    </div>

    @if($list->isEmpty())
        <p class="muted">Belum ada layanan. Tambahkan di atas.</p>
    @else
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Layanan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($list as $svc)
                        <tr>
                            <td>
                                <strong>{{ $svc->label }}</strong>
                                @if($svc->tagline)
                                    <br><span class="muted small">{{ $svc->tagline }}</span>
                                @endif
                            </td>
                            <td class="row-actions">
                                <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.services.edit', $svc) }}">Edit</a>
                                <form method="post" action="{{ route('admin.services.destroy', $svc) }}"
                                      data-confirm='{"title":"Hapus layanan?","desc":"Layanan {{ $svc->label }} akan dihapus. Aksi ini tidak dapat dibatalkan."}'>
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
