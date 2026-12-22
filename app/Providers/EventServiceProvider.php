<?php

namespace App\Providers;

use App\Events\BookingStatusChanged;
use App\Listeners\SendBookingEmail;
use App\Listeners\SendBookingWa;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        BookingStatusChanged::class => [
            SendBookingWa::class,
            SendBookingEmail::class,
        ],
    ];
}
