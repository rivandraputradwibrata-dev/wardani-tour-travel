<?php

namespace App\Observers;

use App\Events\BookingStatusChanged;
use App\Models\Booking;

class BookingObserver
{
    /**
     * Debounce per booking+status — hindari double-event saat form di-submit
     * 2× beruntun (user klik cepat / browser retry POST).
     * 5 detik cukup lebar untuk 2× submit, tapi masih reaktif untuk
     * perubahan status yang benar-benar baru.
     */
    public function updating(Booking $booking): void
    {
        $prev = $booking->getRawOriginal('status');
        $now  = $booking->status;

        // Hanya kirim event saat terjadi transisi NYATA ke status yang bisa
        // di-notifikasi. Menghindari double-send: submit 2× ke status yang
        // sama (`lunas` → `lunas`) tidak memicu email lagi — listener hanya
        // merespons perubahan status, bukan pengulangan nilai yang sama.
        $notifiable = ['konfirmasi', 'lunas', 'dibatalkan'];
        if (! in_array($now, $notifiable, true) || $prev === $now) {
            return;
        }

        // Debounce terakhir: amankan race 2× submit super cepat (event 2×).
        $key   = 'wd_book_status:' . $booking->code . ':' . $now;
        $ts    = cache()->get($key);
        $nowTs = now()->timestamp;

        if ($ts !== null && ($nowTs - $ts) < 5) {
            return; // perubahan yang sama baru saja di-trigger
        }

        cache()->put($key, $nowTs, now()->addSeconds(60));

        event(new BookingStatusChanged($booking, $prev));
    }
}
