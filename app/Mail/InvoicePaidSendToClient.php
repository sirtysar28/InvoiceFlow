<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Models\BusinessProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoicePaidSendToClient extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invoice $invoice,
        public ?BusinessProfile $profile,
        public string $customSubject,
        public string $customMessage,
        public string $pdfData,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->customSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice-paid-client',
            with: [
                'invoice' => $this->invoice,
                'profile' => $this->profile,
                'customMessage' => $this->customMessage,
            ],
        );
    }

    /** Lampirkan PDF bukti lunas (ber-stempel LUNAS). */
    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn () => $this->pdfData,
                "Bukti-Lunas-{$this->invoice->invoice_number}.pdf"
            )->withMime('application/pdf'),
        ];
    }
}
