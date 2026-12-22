<?php

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Kirim email lewat API HTTPS Brevo (port 443), bukan SMTP.
 *
 * Dipakai untuk shared hosting gratis (mis. InfinityFree) yang memblokir
 * port SMTP 25/465/587. Konfigurasi di config/mail.php mailer "brevo":
 *   MAIL_MAILER=brevo
 *   BREVO_API_KEY=xkeysib-...
 *   MAIL_FROM_ADDRESS=alamat-yang-sudah-diverifikasi-di-Brevo
 */
class BrevoApiTransport extends AbstractTransport
{
    public function __construct(
        protected string $apiKey,
        protected string $endpoint = 'https://api.brevo.com/v3/smtp/email',
        protected int $timeout = 15,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();

        $to = $this->addresses($email->getTo());
        if ($to === []) {
            $to = $this->addresses($this->getRecipients($email, $envelope));
        }

        $payload = array_filter([
            'sender' => $this->address($envelope->getSender() ?? ($email->getFrom()[0] ?? null)),
            'to' => $to,
            'cc' => $this->addresses($email->getCc()),
            'bcc' => $this->addresses($email->getBcc()),
            'replyTo' => $this->address($email->getReplyTo()[0] ?? null),
            'subject' => $email->getSubject() ?: '(tanpa subjek)',
            'htmlContent' => $email->getHtmlBody(),
            'textContent' => $email->getTextBody(),
            'attachment' => $this->attachments($email),
        ], static fn ($value) => $value !== null && $value !== [] && $value !== '');

        if (!isset($payload['sender'], $payload['to'])) {
            throw new TransportException('Brevo: alamat pengirim atau penerima kosong.');
        }

        $response = Http::withHeaders([
            'api-key' => $this->apiKey,
            'accept' => 'application/json',
        ])
            ->timeout($this->timeout)
            ->post($this->endpoint, $payload);

        if ($response->failed()) {
            throw new TransportException(sprintf(
                'Brevo API gagal (%d): %s',
                $response->status(),
                $response->json('message') ?? $response->json('error') ?? $response->body()
            ), $response->status());
        }
    }

    /**
     * Penerima utama tanpa CC/BCC (sama seperti ResendTransport Laravel).
     *
     * @return array<int, Address>
     */
    protected function getRecipients(Email $email, \Symfony\Component\Mailer\Envelope $envelope): array
    {
        return array_filter($envelope->getRecipients(), function (Address $address) use ($email) {
            return in_array($address, array_merge($email->getCc(), $email->getBcc()), true) === false;
        });
    }

    protected function address(?Address $address): ?array
    {
        if (!$address) {
            return null;
        }

        return array_filter([
            'email' => $address->getAddress(),
            'name' => $address->getName(),
        ]);
    }

    /**
     * @param  array<int, Address>  $addresses
     * @return array<int, array<string, string>>
     */
    protected function addresses(array $addresses): array
    {
        $items = [];

        foreach ($addresses as $address) {
            $item = $this->address($address);
            if ($item) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @return array<int, array<string, string>>
     */
    protected function attachments(Email $email): array
    {
        $items = [];

        foreach ($email->getAttachments() as $attachment) {
            $headers = $attachment->getPreparedHeaders();
            $filename = $headers->getHeaderParameter('Content-Disposition', 'filename') ?: 'attachment';

            $item = [
                'name' => $filename,
                'content' => preg_replace('/\s+/', '', (string) $attachment->bodyToString()),
            ];

            // Lampiran inline (logo invoice via $message->embed()) memakai contentId.
            if ($attachment->hasContentId()) {
                $item['contentId'] = $attachment->getContentId();
            }

            $items[] = $item;
        }

        return $items;
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
