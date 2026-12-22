@extends('layouts.admin')

@php
    $isEdit = $item->exists;
    $notesRaw = $item->notes_raw ?? '';
@endphp
@section('title', $isEdit ? 'Edit layanan' : 'Tambah layanan')
@section('topbar-title', $isEdit ? 'Edit: ' . $item->label : 'Layanan Baru')
@section('topbar-desc', $isEdit ? 'Ubah detail layanan di sini.' : 'Buat layanan baru yang bisa diassign ke paket.')

@section('content')
<div class="admin-card form-card" data-reveal>
    <form method="post" class="admin-form"
          action="{{ $isEdit ? route('admin.services.update', $item) : route('admin.services.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="form-section">
            <p class="form-section-label">Informasi</p>
            <div class="form-grid">
                <label class="col-2"><span>Nama (label)</span>
                    <input name="label" value="{{ old('label', $item->label) }}" required placeholder="Study Tour & Wisata Edukasi"></label>
                <label class="col-2"><span>Tagline (satu baris)</span>
                    <input name="tagline" value="{{ old('tagline', $item->tagline) }}" placeholder="Pembelajaran di luar kelas yang terstruktur."></label>
                <label class="col-2"><span>Deskripsi <small class="muted">(tampil di website publik, bisa multi-baris)</small></span>
                    <textarea name="description" rows="6" placeholder="Kelas di luar ruang kelas: kurikulum menyesuaikan tujuan, instruktur pendamping…

Tulis beberapa kalimat yang menjelaskan detail layanan. Setiap baris kosong akan menjadi paragraf baru.">{{ old('description', $item->description) }}</textarea></label>
                <label class="col-2"><span>Catatan (satu per baris)</span>
                    <textarea name="notes_raw" rows="4" placeholder="Rombongan siswa diurus penuh (transport, guide, konsumsi)
Dapat disesuaikan dengan tema (budaya, alam, sejarah)">{{ old('notes_raw', $notesRaw) }}</textarea></label>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.services.index') }}">Batal</a>
            <button class="btn btn-ink" type="submit">{{ $isEdit ? 'Simpan' : 'Tambah' }}</button>
        </div>
    </form>
</div>
@endsection
