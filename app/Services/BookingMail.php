<?php

namespace App\Services;

use App\Mail\BookingInvoiceMail;
use App\Models\Booking;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingMail
{
    /**
     * Kirim email notifikasi ke pemesan.
     *
     * $type boleh:
     *   - konfirmasi   : admin set status 'konfirmasi'
     *   - lunas        : admin set status 'lunas' (kirim Mailable HTML invoice)
     *   - dibatalkan  : admin set status 'dibatalkan'
     */
    public function send(Booking $booking, string $type): void
    {
        $to = $booking->email;

        try {
            match ($type) {
                'lunas' => Mail::to($to)->send(new BookingInvoiceMail($booking)),
                default  => $this->sendPlainText($booking, $type),
            };
            Log::info("Email Pemesanan → $to ($type): sent");
        } catch (\Throwable $e) {
            Log::error("Email Pemesanan → $to ($type): FAILED — " . $e->getMessage());
            throw $e;
        }
    }

    private function sendPlainText(Booking $booking, string $type): void
    {
        $code     = $booking->code;
        $nama     = $booking->nama;
        $pkg      = $booking->package_name;
        $days     = $booking->package_days;
        $pax      = (int) $booking->pax;
        $totalRp  = format_rupiah((int) $booking->total);
        $deptDate = date('d M Y', strtotime($booking->date->format('Y-m-d')));

        $subject = match ($type) {
            'konfirmasi'  => "Pemesanan $code - sudah dikonfirmasi",
            'dibatalkan'  => "Pemesanan $code - dibatalkan",
            default       => "Update Pemesanan $code",
        };

        $lines = [
            "Halo $nama,",
            '',
            "Pemesanan kamu: $code",
            "Paket: $pkg · $days",
            "Keberangkatan: $deptDate",
            "Traveler: $pax orang",
            "Total: $totalRp",
            '',
        ];

        if ($type === 'konfirmasi') {
            $lines[] = "Trip kamu sudah dikonfirmasi! Pembayaran total: $totalRp.";
            $lines[] = "Silakan selesaikan pembayaran ke rekening resmi kami.";
        } elseif ($type === 'dibatalkan') {
            $lines[] = "Pemesanan ini sudah dibatalkan.";
            $lines[] = "Untuk klarifikasi atau ajukan ulang, hubungi tim kami.";
        }

        $lines[] = '';
        $lines[] = 'Tim Wardani Tour & Travel';
        $lines[] = 'Email: ' . config('wardani.site.email', 'info@wardanitourtravel.id');

        Mail::raw(implode("\n", $lines), function ($mail) use ($booking, $subject, $lines) {
            $mail->to($booking->email)
                 ->subject($subject)
                 ->from(
                     config('mail.from.address', 'no-reply@wardanitourtravel.id'),
                     'Wardani Tour & Travel'
                 );
        });
    }
}
