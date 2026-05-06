<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class InvoiceNotification extends Notification
{
    use Queueable;

    public function __construct(public Invoice $invoice)
    {}

    public function via($notifiable)
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('New Invoice #' . $this->invoice->invoice_number)
            ->line('Your invoice has been generated.')
            ->action('View Invoice', url('/invoices/' . $this->invoice->id));
    }

    public function toArray($notifiable)
    {
        return [
            'invoice_id' => $this->invoice->id,
            'message' => 'New invoice generated'
        ];
    }
}