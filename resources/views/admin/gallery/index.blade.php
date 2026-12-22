@extends('layouts.admin')

@section('title', 'Foto')
@section('topbar-title', 'Foto')
@section('topbar-desc', 'Unggah dan kelola foto yang tampil di website.')

@section('content')

{{-- ── Upload ── --}}
<div class="admin-card" data-reveal>
    <div class="card-head">
        <h2>Upload Foto</h2>
        <span class="muted small">JPG, PNG, WebP, GIF - maks 20 MB per file</span>
    </div>

    <form method="post" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" id="galleryUploadForm">
        @csrf
        <div class="gallery-upload">
            <input type="file"
                   name="photos[]"
                   id="galleryFiles"
                   multiple
                   accept=".jpeg,.jpg,.png,.webp,.gif"
                   required>
            <button class="btn btn-gold btn-sm" type="submit">Unggah</button>
        </div>
        <div id="galleryPreviews" class="gallery-previews" aria-live="polite"></div>
    </form>
</div>

{{-- ── Daftar foto ── --}}
<div class="admin-card" data-reveal>
    <div class="card-head">
        <h2>Foto Terdaftar</h2>
        <span class="muted small" id="galleryCount">{{ count($photos) }} foto</span>
    </div>

    @if(empty($photos))
        <p class="muted">Belum ada foto di gallery.</p>
    @else
        <div class="gallery-grid">
            @foreach($photos as $photo)
                <div class="gallery-item" data-file="{{ $photo }}">
                    <img src="{{ url('assets/img/Gallery/' . rawurlencode($photo)) }}"
                         alt="{{ $photo }}"
                         loading="lazy">
                    <button type="button"
                            class="gallery-delete"
                            title="Hapus"
                            aria-label="Hapus {{ $photo }}">
                        <svg viewBox="0 0 24 24" width="14" height="14"
                             fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round">
                            <path d="M3 6h18M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2m3 0v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6h14z"/>
                        </svg>
                    </button>
                </div>
            @endforeach
        </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
(function () {
    var csrfToken = @json(csrf_token());
    var deleteUrl = @json(route('admin.gallery.destroy'));
    var countEl   = document.getElementById('galleryCount');

    /* ── Preview file yang dipilih ── */
    var fileInput  = document.getElementById('galleryFiles');
    var previewBox = document.getElementById('galleryPreviews');

    fileInput.addEventListener('change', function () {
        previewBox.innerHTML = '';
        Array.from(fileInput.files).forEach(function (f) {
            var img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            img.alt = f.name;
            previewBox.appendChild(img);
        });
    });

    /* ── Banner sukses (auto-dismiss 5 dtk, konsisten dengan .alert.success global) ── */
    function showBanner(msg, isError) {
        var existing = document.querySelector(isError ? '.alert.error' : '.alert.success');
        if (existing) existing.remove();

        var banner = document.createElement('div');
        banner.className = 'alert ' + (isError ? 'error' : 'success');
        var p = document.createElement('p');
        p.style.cssText = 'margin:0;';
        p.textContent = msg;
        banner.appendChild(p);
        document.querySelector('main.admin-page').prepend(banner);
        if (!isError) setTimeout(function () { banner.remove(); }, 5000);
    }

    /* ── Hapus foto ── */
    document.querySelectorAll('.gallery-delete').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var file = btn.closest('.gallery-item').getAttribute('data-file');
            window.adminConfirm({
                title: 'Hapus foto',
                desc: '"' + file + '" akan dihapus permanen dari server.',
                confirmLabel: 'Hapus',
                cancelLabel: 'Batal',
                onConfirm: function () {
                    // Encode nama file (spasi & kurung) sebelum kirim ke server.
                    var encodedFile = encodeURIComponent(file);
                    var body = new URLSearchParams();
                    body.append('file', encodedFile);
                    var ok = true;

                    fetch(deleteUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: body.toString()
                    })
                    .then(function (r) {
                        if (!r.ok) {
                            ok = false;
                            return r.json().catch(function () { return {}; });
                        }
                        return r.json();
                    })
                    .then(function (json) {
                        if (json && json.message && !ok) {
                            showBanner(json.message, true);
                            return;
                        }
                        var item = btn.closest('.gallery-item');
                        item.style.transition = 'opacity .3s';
                        item.style.opacity = '0';
                        setTimeout(function () { item.remove(); }, 300);
                        if (countEl) {
                            var n = parseInt(countEl.textContent, 10);
                            countEl.textContent = (n > 0 ? n - 1 : 0);
                        }
                        showBanner('1 foto berhasil dihapus.');
                    })
                    .catch(function () {
                        showBanner('Gagal menghapus foto.', true);
                    });
                }
            });
        });
    });
})();
</script>
@endpush
