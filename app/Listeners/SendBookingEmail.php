<?php

namespace App\Listeners;

use App\Events\BookingStatusChanged;
use App\Models\Booking;
use App\Services\BookingMail;

class SendBookingEmail
{
    public function handle(BookingStatusChanged $event): void
    {
        $newStatus = $event->booking->effectiveStatus();

        $type = match ($newStatus) {
            'konfirmasi' => 'konfirmasi',
            'lunas'      => 'lunas',
            'dibatalkan' => 'dibatalkan',
            default      => null,
        };

        if ($type === null) {
            return;
        }

        app(BookingMail::class)->send($event->booking, $type);
    }
}
