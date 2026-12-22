@extends('layouts.admin')

@php
    $isEdit   = $item->exists;
    $includes = $isEdit ? implode("\n", $item->includes) : '';
@endphp
@section('title', $isEdit ? 'Edit paket' : 'Tambah paket')
@section('topbar-title', $isEdit ? 'Edit: ' . $item->name : 'Tambah Paket')
@section('topbar-desc', $isEdit ? 'Ubah detail paket ' . $item->name . ' di sini.' : 'Buat paket perjalanan baru.')

@section('content')
<div class="admin-card form-card" data-reveal>
    <form method="post" class="admin-form" enctype="multipart/form-data"
          action="{{ $isEdit ? route('admin.packages.update', $item) : route('admin.packages.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="form-section">
            <p class="form-section-label">Informasi paket</p>
            <div class="form-grid">
                <label class="col-2"><span>Nama paket</span>
                    <input name="name" value="{{ old('name', $item->name) }}" required placeholder="Bali 4 Hari 3 Malam"></label>
                <label><span>Level (label kecil)</span>
                    <input name="level" value="{{ old('level', $item->level) }}" required placeholder="Populer / Hemat / Premium"></label>
                <label><span>Harga per orang (Rp)</span>
                    <input type="number" name="price" min="0" value="{{ old('price', $item->price) }}" required placeholder="1890000"></label>
                <label><span>Durasi</span>
                    <input name="days" value="{{ old('days', $item->days) }}" required placeholder="4 Hari 3 Malam"></label>
                <label><span>Keterangan pax</span>
                    <input name="people" value="{{ old('people', $item->people) }}" required placeholder="Min. 1 orang, Max. 20 orang"></label>
                <label><span>Min pax (opsional, default 1)</span>
                    <input type="number" name="min_pax" min="1" value="{{ old('min_pax', $item->min_pax ?? 1) }}" placeholder="1"></label>
                <label><span>Kapasitas maks (orang)</span>
                    <input type="number" name="max_pax" min="1" value="{{ old('max_pax', $item->max_pax ?? 99) }}" required></label>
                <label><span>Wilayah</span>
                    <select name="region_id">
                        <option value="">-- Pilih wilayah --</option>
                        @foreach($regions as $r)
                            <option value="{{ $r->id }}" {{ (int) old('region_id', $item->region_id ?? '') === $r->id ? 'selected' : '' }}>
                                {{ $r->label }}
                            </option>
                        @endforeach
                    </select>
                </label>
            </div>
        </div>

        <div class="form-section">
            <p class="form-section-label">Media</p>
            <div class="media-grid">
                <div class="media-preview">
                    <img id="packageImagePreview"
                         src="{{ asset('assets/img/' . ($item->image ?: 'pkg-bali.jpg')) }}"
                         alt=""
                         onerror="this.style.display='none'">
                </div>
                <div class="media-fields">
                    <label><span>Upload gambar</span>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                               @if(!$isEdit) required @endif
                               onchange="document.getElementById('packageImagePreview').src = URL.createObjectURL(this.files[0])">
                    </label>
                    <p class="muted small form-hint">Format: JPG, PNG, atau WebP. Maksimal 2MB.</p>
                    @if($isEdit)
                        <input type="hidden" name="current_image" value="{{ $item->image }}">
                        <p class="muted small">Gambar saat ini: <strong>{{ $item->image }}</strong></p>
                    @endif
                </div>
            </div>
        </div>

        <div class="form-section">
            <p class="form-section-label">Fasilitas / includes</p>
            <label><span>Satu per baris</span>
                <textarea name="includes_raw" rows="8" placeholder="Hotel bintang 4
Sarapan
Transportasi AC">{{ old('includes_raw', $includes) }}</textarea></label>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.packages.index') }}">Batal</a>
            <button class="btn btn-ink" type="submit">{{ $isEdit ? 'Simpan' : 'Tambah' }}</button>
        </div>
    </form>
</div>
@endsection
