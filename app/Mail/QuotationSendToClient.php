<?php

namespace App\Mail;

use App\Models\Quotation;
use App\Models\BusinessProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuotationSendToClient extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Quotation $quotation,
        public ?BusinessProfile $profile,
        public string $customSubject,
        public string $customMessage,
        public ?string $pdfData = null,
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
            view: 'emails.quotation-send-client',
            with: [
                'quotation' => $this->quotation,
                'profile' => $this->profile,
                'customMessage' => $this->customMessage,
                'hasPdf' => !empty($this->pdfData),
            ],
        );
    }

    /** Lampirkan PDF penawaran (opsional). */
    public function attachments(): array
    {
        if (empty($this->pdfData)) {
            return [];
        }

        return [
            Attachment::fromData(
                fn () => $this->pdfData,
                "Penawaran-{$this->quotation->quote_number}.pdf"
            )->withMime('application/pdf'),
        ];
    }
}
