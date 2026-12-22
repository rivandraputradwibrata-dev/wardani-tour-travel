<?php

namespace App\Services;

use App\Models\Booking;

class BookingWa
{
    /**
     * Link wa.me dengan pesan otomatis per status.
     * Admin tinggal klik → WA customer terbuka dengan draft pesan.
     */
    public function link(Booking $booking): string
    {
        return 'https://wa.me/' . wa_e164_id($booking->wa)
            . '?text=' . urlencode($this->message($booking));
    }

    public function message(Booking $booking): string
    {
        $status  = $booking->effectiveStatus();
        $totalRp = format_rupiah((int) $booking->total);
        $context = "Pemesanan: {$booking->code} · {$booking->package_name} · {$booking->package_days}";

        return match ($status) {
            'menunggu_konfirmasi' => "Halo, saya sudah kirim request Pemesanan {$booking->code} untuk paket {$booking->package_name} ({$booking->package_days}). "
                . "Tanggal keberangkatan: " . $booking->date->format('d M Y') . ". "
                . "Jumlah traveler: {$booking->pax} orang. Estimasi total: {$totalRp}. "
                . "Mohon dibantu cek dan dikonfirmasi ketersediaannya. Terima kasih.",

            'konfirmasi' => "Halo {$booking->nama}, $context sudah dikonfirmasi ✅ "
                . "Total: $totalRp. Silakan selesaikan pembayaran ke rekening resmi kami. "
                . "Setelah transfer, konfirmasi di: " . route('booking.check') . " (kode: {$booking->code}).",

            'lunas' => "Halo {$booking->nama}, pembayaran Pemesanan {$booking->code} sudah diterima 🎉 "
                . "Trip ter-lock. Briefing akan kami kirimkan sebelum keberangkatan. Terima kasih!",

            'dibatalkan' => "Halo {$booking->nama}, Pemesanan {$booking->code} kami batalkan. "
                . "Mohon maaf, tim kami akan menghubungi via WhatsApp untuk detail & refund. 🙏",

            default => "Halo {$booking->nama}, ada update untuk Pemesanan {$booking->code}.",
        };
    }
}
