<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** CHK-8: the order number, items, total and address. */
final class OrderConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your order {$this->order->number}");
    }

    public function content(): Content
    {
        $this->order->loadMissing('items');

        return new Content(markdown: 'mail.order-confirmation', with: [
            'order' => $this->order,
            'url' => $this->order->confirmationUrl(),
        ]);
    }
}
