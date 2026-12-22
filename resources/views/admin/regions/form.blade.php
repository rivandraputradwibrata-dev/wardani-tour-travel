@extends('layouts.admin')

@php
    $isEdit = $item->exists;
@endphp
@section('title', $isEdit ? 'Edit wilayah' : 'Tambah wilayah')
@section('topbar-title', $isEdit ? 'Edit: ' . $item->label : 'Tambah Wilayah')
@section('topbar-desc', $isEdit ? 'Ubah wilayah ' . $item->label . ' di sini.' : 'Buat wilayah baru untuk rute perjalanan.')

@section('content')
<div class="admin-card form-card" data-reveal>
    <form method="post" class="admin-form"
          action="{{ $isEdit ? route('admin.regions.update', $item) : route('admin.regions.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="form-section">
            <p class="form-section-label">Informasi wilayah</p>
            <div class="form-grid">
                <label class="col-2"><span>Nama wilayah</span>
                    <input name="label" value="{{ old('label', $item->label) }}" required placeholder="Jawa Timur"></label>
                <label class="col-2"><span>Deskripsi</span>
                    <textarea name="description" rows="3" placeholder="Deskripsi singkat wilayah ini">{{ old('description', $item->description) }}</textarea></label>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost-light btn-sm" href="{{ route('admin.regions.index') }}">Batal</a>
            <button class="btn btn-ink" type="submit">{{ $isEdit ? 'Simpan' : 'Tambah' }}</button>
        </div>
    </form>
</div>
@endsection
