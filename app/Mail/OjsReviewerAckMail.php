<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

class OjsReviewerAckMail extends Mailable
{
    public function __construct(public object $review, public ?string $note = null) {}

    public function envelope(): Envelope
    {
        $replyTo = config('services.ojs.ack_reply_to');
        $cc = config('services.ojs.ack_cc');

        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            replyTo: $replyTo ? [$replyTo] : [],
            subject: 'Ucapan Terima Kasih atas Kontribusi Review Naskah - '.Str::squish($this->review->journal_name),
            cc: $cc,
        );
    }

    public function content(): Content
    {
        $url = config('services.ojs.journal_url');
        $url = filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) ? $url : null;
        return new Content(view: 'emails.ojs-reviewer-ack', text: 'emails.ojs-reviewer-ack-text', with: [
            'journalUrl' => $url,
            'sender' => config('mail.from.address'),
            'institution' => config('mail.from.name'),
        ]);
    }
}
