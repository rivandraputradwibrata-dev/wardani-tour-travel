<?php

namespace App\Listeners;

use App\Events\BookingStatusChanged;
use App\Models\Booking;
use App\Services\WaSender;
use Illuminate\Support\Facades\Log;

class SendBookingWa
{
    public function handle(BookingStatusChanged $event): void
    {
        // WA otomatis hanya untuk status yang customer perlu tahu.
        $informable = array_keys(Booking::statusLabels());

        if (!in_array($event->booking->effectiveStatus(), $informable, true)) {
            return;
        }

        $ok = app(WaSender::class)->sendTo($event->booking);
        Log::info("WA auto → {$event->booking->code} ({$event->booking->effectiveStatus()}): " . ($ok ? 'sent' : 'skipped (API off)'));
    }
}
