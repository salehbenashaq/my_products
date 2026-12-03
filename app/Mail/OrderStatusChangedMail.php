<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public string $previousStatus)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'تحديث حالة طلبك #'.$this->order->id.' — '.$this->order->statusLabel(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.order-status',
            with: [
                'order' => $this->order,
                'previous' => Order::STATUSES[$this->previousStatus] ?? $this->previousStatus,
            ],
        );
    }
}
