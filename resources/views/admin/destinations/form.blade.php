@extends('layouts.admin')

@php $isEdit = $item->exists; @endphp
@section('title', $isEdit ? 'Edit destinasi' : 'Tambah destinasi')
@section('topbar-title', $isEdit ? 'Edit: ' . $item->name : 'Tambah Destinasi')
@section('topbar-desc', $isEdit ? 'Ubah destinasi ' . $item->name . ' di sini.' : 'Buat destinasi wisata baru.')

@section('content')
<div class="destination-form-layout">

    {{-- Left: form --}}
    <div class="admin-card form-card" data-reveal>
        <form method="post" class="admin-form" enctype="multipart/form-data"
              action="{{ $isEdit ? route('admin.destinations.update', $item) : route('admin.destinations.store') }}">
            @csrf
            @if($isEdit) @method('PUT') @endif

            <div class="form-section">
                <p class="form-section-label">Informasi</p>
                <div class="form-grid">
                    <label class="col-2"><span>Nama destinasi</span>
                        <input name="name" value="{{ old('name', $item->name) }}" required placeholder="Komodo"></label>
                    <label><span>Region / pulau</span>
                        <input name="region" value="{{ old('region', $item->region) }}" required placeholder="Nusa Tenggara Timur"></label>
                    <label><span>Tag</span>
                        <input name="tag" value="{{ old('tag', $item->tag) }}" required placeholder="Ikonik"></label>
                    <label><span>Harga mulai (Rp)</span>
                        <input type="number" name="price" min="0" value="{{ old('price', $item->price) }}" required placeholder="1890000"></label>
                    <label><span>Durasi (hari)</span>
                        <input type="number" name="days" min="1" value="{{ old('days', $item->days) }}" required placeholder="3"></label>
                </div>
            </div>

            <div class="form-section">
                <p class="form-section-label">Media</p>
                <label class="file-drop-zone" for="image_file">
                    <div class="file-drop-icon">
                        @if($item->image)
                            <img src="{{ asset('assets/img/' . $item->image) }}" alt=""
                                 onerror="this.parentElement.classList.add('has-error'); this.remove()">
                        @endif
                        <svg viewBox="0 0 24 24" class="file-drop-svg">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                    </div>
                    <p class="file-drop-text">
                        <strong>{{ $item->image ? 'Ganti gambar' : 'Pilih gambar' }}</strong>
                        <span class="muted small">JPG, PNG, atau WebP - maksimal 2 MB</span>
                    </p>
                    <input type="file" id="image_file" name="image_file" accept="image/*"
                           class="file-drop-input"
                           {{ $item->image ? '' : 'required' }}>
                </label>
            </div>

            <div class="form-section">
                <p class="form-section-label">Deskripsi</p>
                <label><span>Deskripsi singkat (opsional)</span>
                    <textarea name="blurb" rows="3"
                              placeholder="Pura di tebing, sawah terasering, dan sunset yang tak pernah membosankan.">{{ old('blurb', $item->blurb) }}</textarea></label>
            </div>

            <div class="form-actions">
                <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.destinations.index') }}">Batal</a>
                <button class="btn btn-ink" type="submit">{{ $isEdit ? 'Simpan' : 'Tambah' }}</button>
            </div>
        </form>
    </div>

    {{-- Right: preview (edit only) --}}
    @if($isEdit)
        <div class="admin-card preview-card" data-reveal>
            <div class="card-head"><h2>Pratinjau</h2></div>
            <div class="preview-thumb">
                <img src="{{ asset('assets/img/' . ($item->image ?: 'bali.jpg')) }}" alt="{{ $item->name }}">
            </div>
            <div class="preview-body">
                <h3>{{ $item->name }}</h3>
                <p class="muted small">{{ $item->region }} · {{ $item->days }} hari</p>
                <div class="preview-price">{{ format_rupiah($item->price) }}</div>
            </div>
        </div>
    @endif
</div>
@endsection
