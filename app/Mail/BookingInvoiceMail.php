<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Log\Logger;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Spatie\LaravelPdf\Facades\Pdf;

class BookingInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Invoice {$this->booking->code} - {$this->booking->package_name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mails.invoice',
            with: [
                'booking' => $this->booking,
            ],
        );
    }

    public function attachments(): array
    {
        // Fallback: kalau driver PDF gagal (mis. dompdf belum terinstall),
        // email tetap terkirim tanpa lampiran — alur update status tidak macet.
        try {
            $pdf = Pdf::html(view('mails.invoice', ['booking' => $this->booking]))
                ->name("Invoice_{$this->booking->code}")
                ->dontCache()
                ->format('A4')
                ->portrait()
                ->margins(12, 12, 12, 12, 'mm')
                ->download();

            return [$pdf->toMailAttachment()];
        } catch (\Throwable $e) {
            $logger = $this->resolveLogger();
            $logger->error('Invoice PDF gagal digenerate, email dikirim tanpa lampiran.', [
                'booking' => $this->booking->code,
                'error'   => $e->getMessage(),
            ]);

            return [];
        }
    }

    private function resolveLogger(): Logger
    {
        return app(Logger::class);
    }
}
