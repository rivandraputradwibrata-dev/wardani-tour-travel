<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class SiteSettingsController extends Controller
{
    private const SECTIONS = [
        'general' => [
            'title' => 'Umum & Identitas',
            'fields' => [
                'company_name'    => ['label' => 'Nama Perusahaan / Brand', 'type' => 'text', 'default' => 'Wardani Tour & Travel'],
                'tagline'         => ['label' => 'Tagline', 'type' => 'text', 'default' => 'Jelajahi Indonesia, rasakan ceritanya.'],
                'about_photo'     => ['label' => 'Foto Tentang Kami & Logo (opsional - tim/facility; tampil di halaman Tentang Kami)', 'type' => 'image', 'default' => ''],
                'about_short'     => ['label' => 'Tentang Kami (singkat) - tampil di halaman Tentang Kami', 'type' => 'textarea', 'default' => 'Wardani Tour & Travel adalah biro perjalanan wisata yang berdiri sejak 8 Agustus 2016 di Depok, Jawa Barat, dan merupakan bagian dari Dipo Group. Dengan dukungan pengalaman di industri perjalanan wisata selama hampir dua dekade, kami hadir untuk memberikan layanan perjalanan yang profesional, nyaman, dan sesuai dengan kebutuhan pelanggan.'],
                'about_body'      => ['label' => 'Tentang Kami (paragraf tambahan) - tampil di halaman Tentang Kami', 'type' => 'textarea', 'default' => "Kami melayani berbagai kebutuhan perjalanan wisata, dengan konsentrasi utama pada study tour, KKL, dan kegiatan perjalanan edukatif. Bagi kami, perjalanan memiliki nilai lebih dari sekadar rekreasi. Setiap perjalanan dapat menjadi kesempatan untuk belajar, mengenal budaya, eksplorasi kekayaan alam Indonesia, serta menciptakan pengalaman yang berkesan.\n\nDidukung oleh tim yang berpengalaman dan profesional, Wardani Tour & Travel berkomitmen untuk memberikan pelayanan terbaik mulai dari perencanaan perjalanan hingga perjalanan selesai. Kami berupaya menjadi partner perjalanan yang dapat diandalkan oleh sekolah, institusi pendidikan, maupun berbagai kalangan yang ingin menjelajahi destinasi wisata Indonesia.\n\nKami percaya bahwa perjalanan yang baik dimulai dari perencanaan yang baik dan pelayanan yang sepenuh hati."],
            ],
        ],
        'vision_mission' => [
            'title' => 'Visi & Misi (halaman Tentang Kami)',
            'fields' => [
                'vision_text'     => ['label' => 'Visi', 'type' => 'textarea', 'default' => 'Menjadi biro perjalanan wisata yang terpercaya, profesional, dan inovatif dalam menghadirkan pengalaman perjalanan yang nyaman, edukatif, dan berkesan bagi seluruh pelanggan.'],
                'mission_items'   => ['label' => 'Misi (satu per baris)', 'type' => 'textarea', 'default' => "Memberikan pelayanan terbaik dengan mengutamakan kenyamanan, keamanan, dan kepuasan pelanggan.\nMenyediakan perjalanan wisata yang berkualitas dengan perencanaan yang matang dan pelayanan yang profesional.\nMendukung kegiatan pendidikan melalui layanan study tour, KKL, dan perjalanan edukatif yang informatif serta menyenangkan.\nMemperkenalkan kekayaan Indonesia melalui perjalanan yang mengangkat potensi alam, budaya, sejarah, dan destinasi wisata nusantara.\nMengembangkan layanan secara berkelanjutan sesuai dengan kebutuhan dan perkembangan industri pariwisata.\nMembangun hubungan jangka panjang dengan pelanggan melalui kepercayaan, integritas, dan pelayanan yang konsisten."],
            ],
        ],
        'strengths' => [
            'title' => 'Keunggulan (halaman Tentang Kami)',
            'fields' => [
                'strength_items'  => ['label' => 'Daftar Keunggulan (format: Judul | Deskripsi, satu per baris)', 'type' => 'textarea', 'default' => "Berpengalaman di Bidang Travel | Didukung pengalaman Dipo Group selama hampir dua dekade di bidang jasa perjalanan wisata, kami memahami kebutuhan dan tantangan dalam menyelenggarakan perjalanan secara profesional.\nFokus pada Wisata Edukatif | Kami memiliki perhatian khusus pada kebutuhan dunia pendidikan, terutama kegiatan study tour dan KKL, dengan konsep perjalanan yang memadukan rekreasi dan edukasi.\nTim Profesional dan Berpengalaman | Setiap perjalanan didukung oleh sumber daya manusia yang berpengalaman, responsif, dan memahami pentingnya pelayanan kepada pelanggan.\nPerjalanan yang Terencana | Kami membantu pelanggan mempersiapkan perjalanan secara menyeluruh agar kegiatan wisata dapat berlangsung secara teratur, nyaman, dan sesuai dengan kebutuhan.\nDestinasi Wisata Indonesia | Kami membantu pelanggan mengeksplorasi berbagai destinasi favorit di Indonesia sekaligus mengenal kekayaan alam, budaya, dan potensi wisata nusantara.\nMengutamakan Kepuasan Pelanggan | Kepuasan pelanggan menjadi salah satu prioritas utama kami. Kami berusaha memberikan pelayanan yang ramah, profesional, dan dapat diandalkan dalam setiap perjalanan.\nPartner Perjalanan yang Dapat Diandalkan | Bagi kami, pelanggan bukan sekadar pengguna jasa, tetapi merupakan partner dalam menciptakan perjalanan yang aman, nyaman, dan berkesan."],
            ],
        ],
        'contact' => [
            'title' => 'Kontak & Jam Operasional',
            'fields' => [
                'phone'         => ['label' => 'No. Telepon / WhatsApp', 'type' => 'text', 'default' => '+62 812-3456-7890'],
                'whatsapp'      => ['label' => 'Nomor WhatsApp (E.164, tanpa +, mis. 6281234567890)', 'type' => 'text', 'default' => '6281234567890'],
                'email'         => ['label' => 'Email', 'type' => 'text', 'default' => 'halo@wardanitourtravel.id'],
                'address'       => ['label' => 'Alamat', 'type' => 'textarea', 'default' => 'Grand Depok City, Sektor Melati Blok D3/17, Kota Depok, Jawa Barat'],
                'maps_link'     => ['label' => 'Link Google Maps (URL lengkap)', 'type' => 'text', 'default' => 'https://maps.app.goo.gl/LNZ156Lu87fFcVaw7'],
                'hours_short'   => ['label' => 'Jam Operasional (singkat, tampil di footer)', 'type' => 'text', 'default' => 'Senin – Sabtu · 08.00 – 16.00 WIB'],
                'hours_note'    => ['label' => 'Catatan Layanan / Respon', 'type' => 'text', 'default' => 'Konsultasi trip via WhatsApp 24 jam.'],
            ],
        ],
        'social' => [
            'title' => 'Media Sosial',
            'fields' => [
                'instagram_url'   => ['label' => 'Instagram', 'type' => 'text', 'default' => ''],
                'facebook_url'    => ['label' => 'Facebook', 'type' => 'text', 'default' => ''],
                'tiktok_url'      => ['label' => 'TikTok', 'type' => 'text', 'default' => ''],
                'youtube_url'     => ['label' => 'YouTube', 'type' => 'text', 'default' => ''],
            ],
        ],
        'hero' => [
            'title' => 'Hero / Banner (Beranda)',
            'fields' => [
                'hero_heading'     => ['label' => 'Heading', 'type' => 'text', 'default' => 'Wardani Tour & Travel'],
                'slideshow_images' => ['label' => 'Foto Slideshow Hero', 'type' => 'image_multi', 'default' => ''],
            ],
        ],
        'footer' => [
            'title' => 'Footer',
            'fields' => [
                'footer_text'     => ['label' => 'Teks Footer', 'type' => 'textarea', 'default' => 'Dibuat untuk petualangan Indonesia.'],
            ],
        ],
    ];

    public function index()
    {
        // Bersihkan field orphane: tidak pernah dipakai oleh view mana pun,
        // agar DB tidak menumpuk setting yang tak berdampak.
        SiteSetting::where('key', 'hero_hero_image')->delete();

        $settings = SiteSetting::allSettings();
        $sections = [];

        foreach (self::SECTIONS as $key => $section) {
            $fields = [];
            foreach ($section['fields'] as $fKey => $fDef) {
                $fullKey = $key . '_' . $fKey;
                $dbValue   = $settings[$fullKey] ?? '';
                $default   = $fDef['default'] ?? '';

                if ($fDef['type'] === 'image_multi') {
                    $val = $dbValue !== '' ? $dbValue : $default;
                    $files = is_array($val) ? array_values(array_filter($val)) : [];
                    if (is_string($val) && $val !== '') {
                        $decoded = json_decode($val, true);
                        $files = is_array($decoded) ? array_values(array_filter($decoded)) : [];
                    }
                    $fields[$fKey] = [
                        'label' => $fDef['label'],
                        'type'  => $fDef['type'],
                        'value' => $files,
                    ];
                    continue;
                }

                $fields[$fKey] = [
                    'label' => $fDef['label'],
                    'type'  => $fDef['type'],
                    'value' => $dbValue !== '' ? $dbValue : $default,
                ];
            }
            $sections[$key] = ['title' => $section['title'], 'fields' => $fields];
        }

        return view('admin.settings.index', compact('sections'));
    }

    public function update(Request $request)
    {
        // Single-image fields
        $imageFields = collect(self::SECTIONS)
            ->flatMap(function ($section, $sectionKey) {
                return collect($section['fields'])->filter(
                    fn ($f) => ($f['type'] ?? '') === 'image'
                )->keys()->map(fn ($k) => $sectionKey . '_' . $k);
            })->values()->all();

        // Multi-image fields (slideshow, gallery, dst.)
        $multiImageFields = collect(self::SECTIONS)
            ->flatMap(function ($section, $sectionKey) {
                return collect($section['fields'])->filter(
                    fn ($f) => ($f['type'] ?? '') === 'image_multi'
                )->keys()->map(fn ($k) => $sectionKey . '_' . $k);
            })->values()->all();

        $rules = array_fill_keys($imageFields, ['nullable', 'image', 'max:2048']);
        foreach ($multiImageFields as $mi) {
            $rules[$mi]        = ['nullable', 'array'];
            $rules[$mi . '.*'] = ['image', 'max:2048'];
        }
        $request->validate($rules);

        // Handle single-image upload
        foreach (self::SECTIONS as $sectionKey => $section) {
            foreach ($section['fields'] as $fieldKey => $fDef) {
                if (($fDef['type'] ?? '') !== 'image') {
                    continue;
                }

                $fullKey = $sectionKey . '_' . $fieldKey;
                $file    = $request->file($fullKey);

                if ($file && $file->isValid()) {
                    $oldPath = SiteSetting::get($fullKey, '');
                    $name    = $fieldKey . '-' . time() . '.' . $file->getClientOriginalExtension();
                    $file->storeAs('assets/img', $name, 'public');

                    // hapus gambar lama dari storage publik
                    if ($oldPath) {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete('assets/img/' . basename($oldPath));
                    }

                    SiteSetting::set($fullKey, $name);
                }
                // tidak upload file baru → pertahankan value lama
                else {
                    $current = $request->input($fullKey, '');
                    SiteSetting::set($fullKey, $current !== '' ? $current : (SiteSetting::get($fullKey, '') ?? ''));
                }
            }
        }

        // Handle multi-image upload (append ke array, tidak hapus yang ada)
        foreach ($multiImageFields as $fullKey) {
            $files = $request->file($fullKey, []);
            if (!is_array($files)) {
                continue;
            }

            $existing = SiteSetting::get($fullKey, []);
            if (!is_array($existing)) {
                $decoded = json_decode((string) $existing, true);
                $existing = is_array($decoded) ? $decoded : [];
            }

            foreach ($files as $file) {
                if (!$file->isValid()) {
                    continue;
                }
                $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)
                    . '-' . time() . '-' . mt_rand(1000, 9999)
                    . '.' . strtolower($file->getClientOriginalExtension());
                $file->storeAs('assets/img', $name, 'public');
                $existing[] = $name;
            }

            SiteSetting::set($fullKey, array_values(array_unique($existing)));
        }

        // Simpan semua field teks
        foreach (self::SECTIONS as $sectionKey => $section) {
            foreach ($section['fields'] as $fieldKey => $fDef) {
                if (($fDef['type'] ?? '') === 'image' || ($fDef['type'] ?? '') === 'image_multi') {
                    continue;
                }
                $fullKey = $sectionKey . '_' . $fieldKey;
                SiteSetting::set($fullKey, $request->input($fullKey, ''));
            }
        }

        log_activity('update_settings', 'SiteSettings', null, 'Pengaturan site diperbarui');

        return back()->with('notice', 'Pengaturan site berhasil disimpan.');
    }

    public function deleteImage(Request $request)
    {
        $allowedKeys = collect(self::SECTIONS)
            ->flatMap(function ($section, $sectionKey) {
                return collect($section['fields'])->keys()
                    ->map(fn ($k) => $sectionKey . '_' . $k);
            })->values()->all();

        $request->validate([
            'key'  => ['required', 'string', 'max:100'],
            'item' => ['nullable', 'string', 'max:200'],
        ]);

        if (!in_array($request->input('key'), $allowedKeys, true)) {
            abort(404, 'Field tidak ditemukan.');
        }

        $fullKey = $request->input('key');
        $item    = $request->input('item');
        $value   = SiteSetting::get($fullKey, '');

        if ($item !== null) {
            // Hapus satu item dari array multi
            $list = is_array($value) ? $value : json_decode((string) $value, true);
            $list = is_array($list) ? array_values(array_diff($list, [$item])) : [];
            \Illuminate\Support\Facades\Storage::disk('public')->delete('assets/img/' . basename($item));
            SiteSetting::set($fullKey, $list);
            log_activity('delete_image', 'SiteSettings', null, 'Gambar dihapus: ' . $item);
            return back()->with('notice', 'Gambar berhasil dihapus.');
        }

        // Hapus single image
        if ($value) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete('assets/img/' . basename($value));
        }
        SiteSetting::set($fullKey, '');

        log_activity('delete_image', 'SiteSettings', null, 'Gambar dihapus: ' . basename($value ?? ''));

        return back()->with('notice', 'Gambar berhasil dihapus.');
    }
}
