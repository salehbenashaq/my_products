<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderPlacedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'تم استلام طلبك #'.$this->order->id.' — معرض صالح وبابقي',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.order-placed',
            with: ['order' => $this->order],
        );
    }
}
