<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the admin about a payment that needs a person. Holds no card or personal details. */
final class PaymentAttention extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Payment $payment,
        public readonly string $reason,
    ) {}

    public function envelope(): Envelope
    {
        $this->payment->loadMissing('order');

        return new Envelope(subject: "Payment for {$this->payment->order->number} needs attention");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.payment-attention', with: [
            'number' => $this->payment->order->number,
            'reason' => $this->reason,
            'status' => $this->payment->status->value,
        ]);
    }
}
