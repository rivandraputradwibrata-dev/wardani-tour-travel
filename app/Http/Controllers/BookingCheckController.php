<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;

class BookingCheckController extends Controller
{
    public function show(Request $request)
    {
        $user  = auth()->user();
        $code  = strtoupper(trim($request->query('kode', '')));

        $booking = null;
        $error   = '';

        if ($code !== '') {
            $query = Booking::where('code', $code);

            if ($user->isStaff()) {
                $booking = $query->first();
            } else {
                $query->where('user_id', $user->id);
                $booking = $query->first();
            }

            if (!$booking) {
                $error = $user->isStaff()
                    ? 'Pemesanan tidak ditemukan. Cek kode yang dimasukkan.'
                    : 'Pemesanan tidak ditemukan di akunmu. Cek kode Pemesanan yang sudah dibuat.';
            }
        }

        $bookingWa = app(\App\Services\BookingWa::class);

        return view('cek-booking', compact('booking', 'code', 'error', 'bookingWa', 'user'));
    }

}
