<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingWa;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingsController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $statusFilter = (string) $request->input('status', '');

        $query = $this->buildQuery($q, $statusFilter);

        $bookings = $query->paginate(20)->withQueryString();
        $bookingWa = app(BookingWa::class);
        return view('admin.bookings.index', compact('bookings', 'bookingWa', 'q', 'statusFilter'));
    }

    public function export(Request $request): StreamedResponse
    {
        $q = trim((string) $request->input('q', ''));
        $statusFilter = (string) $request->input('status', '');

        $rows = $this->buildQuery($q, $statusFilter)->get()->all();

        $headings = [
            'Kode', 'Status', 'Paket', 'Durasi',
            'Jml Pax', 'Harga/org', 'Total',
            'Nama', 'Email', 'WA', 'Tanggal', 'Catatan', 'Dibuat',
        ];

        $fileName = 'bookings_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows, $headings) {
            $fp = fopen('php://output', 'w');
            // BOM UTF-8 — biar Excel nanya-nyain charsetnya, bukan berantakan
            fwrite($fp, "\xEF\xBB\xBF");
            fputcsv($fp, $headings);

            $labels = Booking::statusLabels();
            foreach ($rows as $b) {
                fputcsv($fp, [
                    $b->code,
                    $labels[$b->effectiveStatus()] ?? $b->status,
                    $b->package_name,
                    $b->package_days,
                    $b->pax,
                    number_format($b->price_per_pax, 0, '.', '.'),
                    number_format($b->total, 0, '.', '.'),
                    $b->nama,
                    $b->email,
                    $b->wa,
                    $b->date->format('d/m/Y'),
                    $b->catatan,
                    $b->created_at->format('d/m/Y H:i'),
                ]);
            }

            fclose($fp);
        }, $fileName, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Cache-Control'       => 'max-age=0',
            'Pragma'              => 'public',
        ]);
    }

    public function show(string $code)
    {
        $booking = Booking::where('code', $code)->firstOrFail();
        $bookingWa = app(BookingWa::class);
        return view('admin.bookings.show', compact('booking', 'bookingWa'));
    }

    /** JSON: baris booking terbaru (max 10) — dipakai auto-inject di halaman index. */
    public function latestRows()
    {
        $bookingWa = app(BookingWa::class);

        $rows = Booking::latest('created_at')->take(10)->get()->map(function ($b) use ($bookingWa) {
            return [
                'code'    => $b->code,
                'status'  => $b->effectiveStatus(),
                'label'   => $b->statusLabel(),
                'pkg'     => $b->package_name,
                'meta'    => $b->pax . ' org · ' . $b->package_days,
                'name'    => $b->nama,
                'date'    => $b->date->format('d M Y'),
                'total'   => format_rupiah((int) $b->total),
                'wa'      => $bookingWa->link($b),
                'url'     => route('admin.bookings.show', $b->code),
                'created' => $b->created_at->toIso8601String(),
            ];
        });

        return response()->json(['rows' => $rows]);
    }

    public function updateStatus(Request $request)
    {
        $code   = trim($request->input('code', ''));
        $status = trim($request->input('status', ''));
        $catatan = $request->input('catatan');

        $booking = Booking::where('code', $code)->first();
        if (!$booking) {
            return back()->with('notice', 'Gagal memperbarui status. Pemesanan tidak ditemukan.');
        }

        $validStatuses = array_keys(Booking::statusLabels());
        if (!in_array($status, $validStatuses, true)) {
            return back()->with('notice', 'Status tidak valid.');
        }

        $oldStatus = $booking->status;
        $update = ['status' => $status];
        if ($catatan !== null && $catatan !== '') {
            $update['catatan'] = $catatan;
        }
        $booking->update($update);

        $logMsg = "Status Pemesanan $code: $oldStatus → $status";
        if (isset($update['catatan'])) {
            $logMsg .= " · Catatan: " . $update['catatan'];
        }
        log_activity(
            'update_status',
            'Pemesanan',
            $code,
            $logMsg
        );

        if ($status === 'lunas') {
            session()->flash('invoiceSent', [
                'code'  => $code,
                'email' => $booking->email,
            ]);
        }

        return back()->with('notice', 'Status ' . $code . ' diperbarui.');
    }

    private function buildQuery(string $q, string $statusFilter)
    {
        $query = Booking::latest('created_at');

        if ($statusFilter !== '') {
            $query->where(function ($c) use ($statusFilter) {
                $c->where('status', $statusFilter);
                foreach (Booking::legacyStatusesFor($statusFilter) as $legacy) {
                    $c->orWhere('status', $legacy);
                }
            });
        }
        if ($q !== '') {
            $query->where(function ($c) use ($q) {
                $c->where('code', 'like', "%{$q}%")
                  ->orWhere('nama', 'like', "%{$q}%")
                  ->orWhere('wa', 'like', "%{$q}%")
                  ->orWhere('package_name', 'like', "%{$q}%");
            });
        }

        return $query;
    }
}
