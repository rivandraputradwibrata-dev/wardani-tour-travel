<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Package;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function create(Request $request)
    {
        $slug = $request->input('paket', '');
        $pkg  = $slug !== '' ? Package::where('slug', $slug)->first() : null;

        if (!$pkg) {
            return redirect()->route('paket');
        }

        $user = auth()->user();
        return view('booking.create', [
            'package' => $pkg,
            'user'    => $user,
            'old'     => $request->all(),
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'paket'   => 'required|string|exists:packages,slug',
            'date'    => 'required|date|after_or_equal:today',
            'pax'     => 'required|integer',
            'nama'    => 'required|string|max:100',
            'wa'      => 'required|string|regex:/^[0-9+\s()-]{8,20}$/',
            'catatan' => 'nullable|string',
        ]);

        $pkg = Package::where('slug', $validated['paket'])->first();
        $pax = (int) $validated['pax'];

        if ($pax < $pkg->min_pax || $pax > $pkg->max_pax) {
            return redirect()->route('booking.create', ['paket' => $pkg->slug])
                ->withInput()
                ->withErrors(['pax' => "Jumlah traveler harus antara {$pkg->min_pax}–{$pkg->max_pax} orang."]);
        }

        $total = $pkg->price * $pax;

        $booking = Booking::create([
            'code'           => Booking::generateCode(),
            'user_id'        => $user->id,
            'status'         => 'menunggu_konfirmasi',
            'package_slug'   => $pkg->slug,
            'package_id'     => $pkg->id,
            'package_name'   => $pkg->name,
            'package_days'   => $pkg->days,
            'price_per_pax'  => $pkg->price,
            'pax'            => $pax,
            'date'           => $validated['date'],
            'nama'           => $validated['nama'],
            'email'          => $user->email,
            'wa'            => wa_e164_id($validated['wa']),
            'catatan'        => $validated['catatan'] ?? '',
            'total'          => $total,
        ]);

        return redirect()->route('booking.success', ['kode' => $booking->code]);
    }

    public function success(Request $request)
    {
        $user = auth()->user();

        if ($user->isStaff()) {
            return redirect()->route('admin.bookings');
        }

        $code = $request->query('kode', '');
        $booking = $code !== ''
            ? Booking::where('code', $code)->where('user_id', $user->id)->first()
            : null;

        if (!$booking) {
            return redirect()->route('user.dashboard');
        }

        $bookingWa = app(\App\Services\BookingWa::class);
        return view('booking.success', ['booking' => $booking, 'bookingWa' => $bookingWa]);
    }
}
