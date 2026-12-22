<?php

return [
    'site' => [
        'name'     => 'Wardani Tour & Travel',
        'tagline'  => 'Jelajahi Indonesia, rasakan ceritanya.',
        'phone'    => '+62 812-3456-7890',
        'whatsapp' => '6281296774871',
        'email'    => 'halo@wardanitourtravel.id',
        'address'  => 'Grand Depok City, Sektor Melati Blok D3/17, Kota Depok, Jawa Barat',
    ],
    'bank' => [
        'name'   => 'BCA',
        'account' => '1234567890',
        'holder' => 'PT Wardani Tour & Travel',
    ],
    'admin' => [
        'user' => 'admin',
        'pass' => 'wardani2026',
    ],
    'wa' => [
        // API key Fonnte (fonnte.id). Kosongkan / set 'enable' false untuk
        // mode manual (tombol salin WA) tanpa auto-kirim.
        'enable' => env('WA_API_ENABLE', false),
        'key'    => env('FONNTE_API_KEY', ''),
    ],
];
