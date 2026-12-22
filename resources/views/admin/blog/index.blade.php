@extends('layouts.admin')

@section('title', 'Blog')
@section('topbar-title', 'Blog')
@section('topbar-desc', 'Tulis dan kelola artikel konten website.')

@section('content')
<div class="admin-card" data-reveal>
    <div class="card-head">
        <span class="muted small">{{ $list->count() }} artikel</span>
        <a class="btn btn-gold btn-sm" href="{{ route('admin.blog.create') }}">+ Tulis</a>
    </div>
    @if($list->isEmpty())
        <p class="muted">Belum ada artikel. Mulai tulis yang pertama.</p>
    @else
        <div class="table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th>Judul</th><th>Kategori</th><th>Status</th>
                <th>Diterbitkan</th><th></th>
            </tr></thead>
            <tbody>
                @foreach($list as $post)
                    <tr>
                        <td>
                            <strong>{{ $post->title }}</strong>
                            @if($post->excerpt)<div class="muted small">{{ \Illuminate\Support\Str::limit($post->excerpt, 90) }}</div>@endif
                        </td>
                        <td>{{ $post->category }}</td>
                        <td>
                            <span class="status-badge status-{{ $post->published ? 'lunas' : 'menunggu_konfirmasi' }}">
                                {{ $post->published ? 'Publik' : 'Draf' }}
                            </span>
                        </td>
                        <td class="muted small">
                            {{ $post->published_at ? $post->published_at->format('d M Y H:i') : '-' }}
                        </td>
                        <td class="row-actions">
                            <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.blog.edit', $post) }}">Edit</a>
                            <form method="post" action="{{ route('admin.blog.destroy', $post) }}"
                                  data-confirm='{"title":"Hapus artikel?","desc":"Artikel {{ $post->title }} akan dihapus. Aksi ini tidak dapat dibatalkan."}'>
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
