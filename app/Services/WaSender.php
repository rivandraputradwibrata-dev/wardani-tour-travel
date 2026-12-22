<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WaSender
{
    /**
     * Kirim WA otomatis ke customer via Fonnte.
     * No-op bila API dinonaktifkan (mode manual / tombol salin WA).
     */
    public function sendTo(Booking $booking): bool
    {
        if (!config('wardani.wa.enable') || empty(config('wardani.wa.key'))) {
            return false;
        }

        $phone = preg_replace('/[^0-9]/', '', $booking->wa);
        if (str_starts_with($phone, '08')) {
            $phone = '62' . substr($phone, 2);
        }

        $url = rtrim((string) env('FONNTE_ENDPOINT', 'https://developer.fonnte.com/api/v2/message/send-whatsapp-text'), '/');

        try {
            $res = Http::timeout(10)
                ->acceptJson()
                ->post($url, [
                    'apikey' => config('wardani.wa.key'),
                    'number' => $phone,
                    'text'   => app(BookingWa::class)->message($booking),
                ]);

            // Fonnte: sukses = {"status":"ok",...}. Gagal = {"status":"gagal"...}
            $ok = $res->successful() && $res->json('status') === 'ok';
            if (!$ok) {
                Log::warning("Fonnte WA gagal → {$booking->code} ({$booking->status}): " . $res->body());
            }
            return $ok;
        } catch (ConnectionException) {
            return false;
        }
    }
}
