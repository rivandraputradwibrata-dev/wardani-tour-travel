<?php

namespace App\Services;

/**
 * Katalog layanan Wardani Tour & Travel.
 *
 * Setiap layanan menunjuk ke paket yang SUDAH ADA di tabel packages
 * (via slug) — tidak ada data baru yang disimpan di DB. Ini adalah
 * konten statis + pemetaan, sengaja bukan model Eloquent.
 *
 * Struktur satu layanan:
 *   key, label, icon, tagline, desc (2 kalimat), packages[] (slug),
 *   cta ('booking' | 'penawaran'), notes[] (opsional, bullet di halaman).
 */
class WardaniServices
{
    public function all(): array
    {
        return [
            'study-tour' => [
                'key'      => 'study-tour',
                'label'    => 'Study Tour & Wisata Edukasi',
                'icon'     => 'book',
                'tagline'  => 'Pembelajaran di luar kelas yang terstruktur.',
                'desc'     => "Kelas di luar ruang kelas: kurikulum menyesuaikan tujuan, instruktur pendamping, dan bahan aktivitas. Cocok untuk SD–SMA yang ingin belajar sambil melihat langsung.",
                'packages' => ['bandung-city-day-trip', 'bogor-puncak-escape', 'semarang-heritage-edu-trip', 'solo-cultural-trip'],
                'cta'      => 'booking',
                'notes'    => [
                    'Rombongan siswa diurus penuh (transport, guide, konsumsi)',
                    'Dapat disesuaikan dengan tema (budaya, alam, sejarah)',
                    'Maks. 40 siswa per rombongan',
                ],
            ],

            'keluarga' => [
                'key'      => 'keluarga',
                'label'    => 'Paket Wisata Keluarga',
                'icon'     => 'heart',
                'tagline'  => 'Trip santai untuk semua umur.',
                'desc'     => "Paket yang ramah anak & lansia: tempo lebih lambat, akomodasi nyaman, dan pilihan menu bisa disesuaikan. Cocok untuk liburan mingguan atau libur panjang keluarga.",
                'packages' => ['bali-hidden-gems', 'bogor-puncak-escape', 'bandung-city-day-trip', 'jogja-heritage-walk'],
                'cta'      => 'booking',
                'notes'    => [
                    'Fleksibel untuk keluarga besar',
                    'Akomodasi bisa upgrade sesuai budget',
                    'Opsi private trip untuk keluarga',
                ],
            ],

            'rombongan' => [
                'key'      => 'rombongan',
                'label'    => 'Paket Wisata Rombongan',
                'icon'     => 'users',
                'tagline'  => 'Paling hemat saat jalan bareng banyak orang.',
                'desc'     => "Diskon per orang makin banyak saat rombongan. Cocok untuk komunitas, arisan kantor, reunian, atau keluarga besar yang mau trip bareng dengan harga terbaik.",
                'packages' => ['komodo-sailing-escape', 'labuan-bajo-3-hari', 'bali-hidden-gems', 'pahawang-lampung'],
                'cta'      => 'booking',
                'notes'    => [
                    'Min. 8 orang untuk harga rombongan',
                    'Itinerary bisa dikustomisasi',
                    'Pembayaran bisa cicilan 2x',
                ],
            ],

            'korporat' => [
                'key'      => 'korporat',
                'label'    => 'Corporate Gathering & Outing',
                'icon'     => 'briefcase',
                'tagline'  => 'Sesuai aturan & budaya perusahaan.',
                'desc'     => "Outing, retreat, team building, sampai acara launching produk. Kami handle dari itinerary, tempat, katering, sampai dokumentasi. Cocok untuk tim 20–200 orang.",
                'packages' => ['labuan-bajo-3-hari', 'bali-hidden-gems', 'komodo-sailing-escape'],
                'cta'      => 'penawaran',
                'notes'    => [
                    'Briefing & team building session',
                    'Fasilitas AV & branding acara',
                    'Dokumentasi foto & video',
                ],
            ],

            'kkk' => [
                'key'      => 'kkk',
                'label'    => 'KKL & Perjalanan Institusi',
                'icon'     => 'flag',
                'tagline'  => 'Dukungan resmi untuk program kampus & dinas.',
                'desc'     => "Kerja Kunjung & Kemitraan (KKL) untuk program kampus, atau perjalanan dinas institusi pemerintahan. Kami bantu perizinan, akomodasi, dan pendampingan selama kegiatan.",
                'packages' => ['semarang-heritage-edu-trip', 'bandung-city-day-trip', 'solo-cultural-trip', 'jogja-heritage-walk'],
                'cta'      => 'penawaran',
                'notes'    => [
                    'Sesuai standar & kebutuhan institusi',
                    'Materi & kunjungan ke institusi mitra',
                    'Pendampingan penuh selama kegiatan',
                ],
            ],

            'open-trip' => [
                'key'      => 'open-trip',
                'label'    => 'Open Trip',
                'icon'     => 'calendar',
                'tagline'  => 'Jadwal tetap, ikut dan langsung berangkat.',
                'desc'     => "Jadwal dan harga sudah kami set. Tinggal pilih tanggal, bayar, dan berangkat - tanpa perlu merancang itinerary sendiri. Cocok untuk solo traveler atau rombongan kecil.",
                'packages' => ['komodo-sailing-escape', 'labuan-bajo-3-hari', 'bali-hidden-gems', 'pahawang-lampung'],
                'cta'      => 'booking',
                'notes'    => [
                    'Jadwal diumumkan di bagian galeri',
                    'Harga sudah termasuk guide & transport',
                    'Sisa seat terbatas per keberangkatan',
                ],
            ],

            'private' => [
                'key'      => 'private',
                'label'    => 'Private Trip',
                'icon'     => 'key',
                'tagline'  => 'Itinerary & jadwal sepenuhnya milikmu.',
                'desc'     => "Pilih destinasi, tanggal, dan rute sesukamu. Driver & guide khusus tim kamu, tempo bebas, dan akomodasi sesuai budget. Cocok untuk pasangan, keluarga kecil, atau tim close friend.",
                'packages' => ['bali-hidden-gems', 'komodo-sailing-escape', 'bogor-puncak-escape', 'jogja-heritage-walk'],
                'cta'      => 'booking',
                'notes'    => [
                    'Itinerary bisa disesuaikan hari demi hari',
                    'Driver & guide 1:1 dengan rombonganmu',
                    'Cocok untuk 2–6 orang',
                ],
            ],

            'religi' => [
                'key'      => 'religi',
                'label'    => 'Wisata Religi',
                'icon'     => 'prayer',
                'tagline'  => 'Kunjungan tempat ibadah & ziarah terlayani.',
                'desc'     => "Tur ke tempat-tempat ibadah dan ziarah dengan pendampingan ahli. Kami siap bantu perizinan khusus, akomodasi di dekat lokasi, dan itinerary yang tenang.",
                'packages' => ['jogja-heritage-walk', 'solo-cultural-trip'],
                'cta'      => 'penawaran',
                'notes'    => [
                    'Konsultasi itinerary dengan tim kami',
                    'Pilihan ziarah di Yogyakarta & Jawa Tengah',
                    'Transport & akomodasi dekat lokasi',
                ],
            ],

            'akomodasi' => [
                'key'      => 'akomodasi',
                'label'    => 'Penyediaan Akomodasi',
                'icon'     => 'home',
                'tagline'  => 'Hotel, villa, dan homestay pilihan kami.',
                'desc'     => "Pemesanan akomodasi tanpa paket wisata - hanya penginapan. Kami punya jaringan hotel, villa, dan homestay yang sudah kami cek sendiri, jadi aman dan bisa disesuaikan budget.",
                'packages' => [],
                'cta'      => 'booking',
                'notes'    => [
                    'Pilihan bintang 3 sampai villa private',
                    'Bisa tambahan transport & guide',
                    'Harga sudah termasuk pajak',
                ],
            ],

            'event' => [
                'key'      => 'event',
                'label'    => 'Event & Trip Management',
                'icon'     => 'globe',
                'tagline'  => 'Dari konsep sampai pelaksanaan, kami urus.',
                'desc'     => "Rencana event, trip institusi, atau kegiatan korporasi besar — kami handle dari A sampai Z: perizinan, vendor, logistik, dokumentasi. Cocok untuk acara 50+ peserta.",
                'packages' => [],
                'cta'      => 'penawaran',
                'notes'    => [
                    'Proposal & RAB lengkap',
                    'Dokumentasi foto & video',
                    'Laporan kegiatan setelah acara',
                ],
            ],
        ];
    }

    public function get(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    /** Cari slug key dari URL slug (URL pakai hyphen, key juga hyphen, jadi langsung cocok). */
    public function findByKey(string $key): ?array
    {
        return $this->get($key);
    }

    /** Slug key semua layanan untuk route model binding / iterasi. */
    public function keys(): array
    {
        return array_keys($this->all());
    }
}
