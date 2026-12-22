<?php

use App\Models\ActivityLog;
use App\Models\Destination;
use App\Models\Package;
use App\Models\SiteSetting;
use App\Models\Testimonial;

if (!function_exists('format_rupiah')) {
    function format_rupiah(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}

if (!function_exists('format_paket_days')) {
    /**
     * Normalisasi teks durasi paket agar tidak ganda, mis. "1 Hari hari" → "1 Hari".
     */
    function format_paket_days(?string $days): string
    {
        $d = trim((string) $days);
        if ($d === '') {
            return '';
        }
        return (string) preg_replace('/(\b\d+\s*Hari)\s*hari\b/i', '$1', $d);
    }
}

if (!function_exists('wa_e164_id')) {
    /**
     * Normalisasi nomor WA Indonesia ke format E.164 (tanpa +).
     * 0813-8905-2766 / 6281389052766 / +62 813-8905-2766 → 6281389052766
     */
    function wa_e164_id(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw);
        if (strlen($digits) === 1 && $digits === '0') {
            return '62';
        }
        if (strlen($digits) > 1 && $digits[0] === '0') {
            return '62' . substr($digits, 1);
        }
        return $digits;
    }
}

if (!function_exists('site_setting')) {
    /**
     * Ambil nilai SiteSetting, fallback ke config('wardani.site.*').
     */
    function site_setting(string $key, string $default = ''): string
    {
        $val = SiteSetting::get($key);
        if ($val !== null && $val !== '') {
            return $val;
        }

        $configMap = [
            'general_company_name' => 'wardani.site.name',
            'general_tagline'      => 'wardani.site.tagline',
            'contact_phone'        => 'wardani.site.phone',
            'contact_email'        => 'wardani.site.email',
            'contact_address'      => 'wardani.site.address',
        ];

        if (isset($configMap[$key])) {
            $configVal = config($configMap[$key]);
            if ($configVal !== null) {
                return (string) $configVal;
            }
        }

        return $default;
    }
}

if (!function_exists('site_image_url')) {
    /**
     * URL gambar site: cek storage publik dulu, lalu public/assets/img (legacy).
     * Mendukung URL eksternal apa adanya.
     */
    function site_image_url(?string $name, string $fallback = ''): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return $fallback;
        }
        if (preg_match('#^https?://#i', $name)) {
            return $name;
        }

        $base = basename($name);
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists('assets/img/' . $base)) {
            return \Illuminate\Support\Facades\Storage::url('assets/img/' . $base);
        }
        if (is_file(public_path('assets/img/' . $base))) {
            return asset('assets/img/' . $base);
        }

        return $fallback;
    }
}

if (!function_exists('service_icon_svg')) {
    /**
     * Ambil path SVG untuk icon layanan. Nama yang tak dikenal
     * jatuh ke globe. Dipakai di kartu layanan (svc2-card) halaman publik.
     */
    function service_icon_svg(string $name): string
    {
        static $map = [
            'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 010 18M12 3a15 15 0 000 18"/>',
            'book'     => '<path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/>',
            'heart'    => '<path d="M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.6l-1-1a5.5 5.5 0 00-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 000-7.8z"/>',
            'users'    => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>',
            'briefcase'=> '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/>',
            'flag'     => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>',
            'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
            'key'      => '<path d="M21 2l-2 2m-7.6 7.6a5.5 5.5 0 11-7.8 7.8 5.5 5.5 0 017.8-7.8zm0 0L15 10l3 3 2.5-2.5"/>',
            'prayer'   => '<path d="M12 2l4 4-4 16-4-16z"/><path d="M8 6h8"/>',
            'home'     => '<path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        ];
        return $map[$name] ?? $map['globe'];
    }
}

if (!function_exists('service_icon_tone')) {
    /**
     * Kelas tone per-ikon (svc2-icon--amber / --teal / --rose / --blue /
     * --violet / --slate). Dipakai di kartu layanan untuk pewarnaan.
     */
    function service_icon_tone(string $name): string
    {
        static $map = [
            'globe'     => 'blue',
            'book'      => 'amber',
            'heart'     => 'rose',
            'users'     => 'blue',
            'building'  => 'slate',
            'calendar'  => 'teal',
            'flag'      => 'amber',
            'compass'   => 'violet',
            'users'     => 'blue',
            'family'    => 'teal',
            'cap'       => 'violet',
            'key'       => 'amber',
            'prayer'    => 'violet',
            'home'      => 'teal',
        ];
        return $map[$name] ?? 'slate';
    }
}

if (!function_exists('service_icon_pair')) {
    /**
     * Pasang ikon per layanan: [lineart, mini-solid].
     * Lineart = ikon utama (stroke, besar, di tengah chip).
     * Mini-solid = ikon aksen kecil (fill, di kanan-bawah chip).
     */
    function service_icon_pair(string $name): array
    {
        static $map = [
            'globe'     => [
                '<circle cx="12" cy="12" r="8"/><path d="M3 12h18M12 4a14 14 0 010 16M12 4a14 14 0 000 16"/>',
                '<circle cx="12" cy="12" r="4"/><path d="M12 6v6l4 2"/>',
            ],
            'book'      => [
                '<path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/>',
                '<path d="M12 5v14"/><path d="M5 8h5M5 12h5M14 8h5M14 12h5"/>',
            ],
            'heart'     => [
                '<path d="M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.6l-1-1a5.5 5.5 0 00-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 000-7.8z"/>',
                '<path d="M12 7c1.5-1.5 4-.5 4 1.5 0 2.5-4 4.5-4 4.5s-4-2-4-4.5c0-2 2.5-3 4-1.5z"/>',
            ],
            'users'     => [
                '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>',
                '<path d="M21 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>',
            ],
            'building'  => [
                '<rect x="3" y="5" width="18" height="16" rx="1.5"/><path d="M7 9h3M7 13h3M7 17h3M14 9h3M14 13h3M14 17h3"/>',
                '<rect x="8" y="9" width="8" height="4" rx=".5"/>',
            ],
            'flag'      => [
                '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>',
                '<path d="M4 3v12"/>',
            ],
            'compass'   => [
                '<circle cx="12" cy="12" r="9"/><path d="M12 5l2.5 5.5L20 12l-5.5 2.5L12 20l-2.5-5.5L4 12l5.5-2.5z"/>',
                '<circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/>',
            ],
            'key'       => [
                '<path d="M21 2l-2 2m-7.6 7.6a5.5 5.5 0 11-7.8 7.8 5.5 5.5 0 017.8-7.8zm0 0L15 10l3 3 2.5-2.5"/>',
                '<circle cx="9" cy="14" r="2.5"/>',
            ],
            'prayer'    => [
                '<path d="M12 2l4 4-4 16-4-16z"/><path d="M8 6h8"/>',
                '<path d="M12 8c1.5 1.5 2.5 3 2.5 5s-1 3.5-2.5 5c-1.5-1.5-2.5-3-2.5-5s1-3.5 2.5-5z"/>',
            ],
            'home'      => [
                '<path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
                '<path d="M9 12h6v10H9z"/>',
            ],
            'cap'       => [
                '<path d="M2 10l10-5 10 5-10 5z"/><path d="M6 12v4c0 2 4 4 6 4s6-2 6-4v-4"/>',
                '<circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/>',
            ],
        ];
        $default = $map['globe'];
        return $map[$name] ?? $default;
    }
}

if (!function_exists('asset_v')) {
    /**
     * URL aset + penanda versi otomatis (?v=<hash isi file>).
     *
     * Dipakai untuk CSS/JS supaya browser di HP langsung mengambil file baru
     * setiap kali isi file di server berubah - tanpa perlu hard refresh
     * atau menaikkan angka versi manual.
     *
     * Memakai hash isi file (bukan hanya mtime) karena upload via FTP/zip
     * kadang mempertahankan timestamp lama; hash selalu berubah walau isi
     * file berubah 1 karakter.
     *
     * Lokasi file dicari berurutan karena struktur folder di shared hosting
     * berbeda dari lokal (kode di /htdocs/wardani-app, aset di /htdocs/assets).
     */
    function asset_v(string $path): string
    {
        static $resolved = [];

        $path = ltrim($path, '/');
        if (isset($resolved[$path])) {
            return $resolved[$path];
        }

        $url = asset($path);

        $candidates = [
            public_path($path),            // lokal: public/assets/...
            base_path('../' . $path),      // shared hosting: /htdocs/assets/... (app di /htdocs/wardani-app)
            base_path($path),              // cadangan: assets/ di dalam root aplikasi
        ];

        foreach ($candidates as $file) {
            $real = @realpath($file);
            if ($real !== false && is_file($real)) {
                $hash = @md5_file($real);
                $version = $hash !== false
                    ? substr($hash, 0, 12)
                    : (string) @filemtime($real);

                $url .= '?v=' . $version;
                break;
            }
        }

        return $resolved[$path] = $url;
    }
}

if (!function_exists('log_activity')) {
    /**
     * Simpan log aktivitas ke activity_logs.
     */
    function log_activity(
        string $action,
        ?string $entity = null,
        ?string $entityId = null,
        ?string $description = null,
        bool $withAuth = true,
    ): void {
        $user = $withAuth ? auth()->id() : null;
        $name = $user
            ? (\App\Models\User::find($user)->name ?? 'admin')
            : 'system';

        ActivityLog::create([
            'action'       => $action,
            'entity'       => $entity,
            'entity_id'    => $entityId,
            'description'  => $description,
            'user_name'    => $name,
            'ip_address'   => request()->ip(),
            'created_at'   => now(),
        ]);
    }
}
