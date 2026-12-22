@extends('layouts.admin')

@php $isEdit = $item->exists; @endphp
@section('title', $isEdit ? 'Edit artikel' : 'Tulis artikel')
@section('topbar-title', $isEdit ? 'Edit: ' . $item->title : 'Tulis Artikel')
@section('topbar-desc', $isEdit ? 'Ubah artikel ini.' : 'Buat artikel blog baru.')

@section('content')
<div class="admin-card form-card" data-reveal>
    <form method="post" class="admin-form"
          action="{{ $isEdit ? route('admin.blog.update', $item) : route('admin.blog.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="form-section">
            <p class="form-section-label">Informasi artikel</p>
            <div class="form-grid">
                <label class="col-2"><span>Judul</span>
                    <input name="title" value="{{ old('title', $item->title) }}" required
                           placeholder="Tips traveling ke Bali 2026"></label>
                <label><span>Kategori</span>
                    <input name="category" value="{{ old('category', $item->category) }}"
                           placeholder="Berita"></label>
                <label><span>Tanggal terbit</span>
                    <input type="date" name="published_at"
                           value="{{ old('published_at', $item->published_at?->format('Y-m-d')) }}"></label>
                <label class="check-label"><input type="checkbox" name="published" value="1"
                           {{ old('published', $item->published) ? 'checked' : '' }}>
                    <span>Publik (lihat di situs)</span></label>
            </div>
        </div>

        <div class="form-section">
            <p class="form-section-label">Media</p>
            <div class="media-grid">
                <div class="media-preview">
                    <img src="{{ asset('assets/img/' . ($item->image ?: 'hero.jpg')) }}" alt=""
                         onerror="this.style.display='none'">
                </div>
                <div class="media-fields">
                    <label><span>Nama gambar (opsional)</span>
                        <input name="image" value="{{ old('image', $item->image) }}"
                               placeholder="hero.jpg">
                    </label>
                    <p class="muted small form-hint">Letakkan file di <code>public/assets/img/</code>. Nama tanpa path, contoh: <code>hero.jpg</code>.</p>
                </div>
            </div>
        </div>

        <div class="form-section">
            <p class="form-section-label">Isi konten</p>
            <label><span>Excerpt / ringkasan (opsional)</span>
                <textarea name="excerpt" rows="2">{{ old('excerpt', $item->excerpt) }}</textarea></label>
            <label style="margin-top:1rem;"><span>Isi artikel</span>
                <textarea name="body" rows="14" required
                          placeholder="Tulis isi artikel… (satu paragraf per baris)">{{ old('body', $item->body) }}</textarea></label>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.blog.index') }}">Batal</a>
            <button class="btn btn-ink" type="submit">{{ $isEdit ? 'Simpan' : 'Publikasikan' }}</button>
        </div>
    </form>
</div>
@endsection
