<?php

namespace App\Mail;

use App\Models\Reservations;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CheckoutCompleted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Reservations $reservation
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Thank you for staying with us',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.checkout-completed',
            with: [
                'reservation' => $this->reservation,
            ],
        );
    }
}
