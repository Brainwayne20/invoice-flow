<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\View;

class InvoiceReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Invoice $invoice,
        public string $level = 'friendly'
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $subject = $this->getSubject();

        $view = $this->resolveView();

        return (new MailMessage)
            ->subject($subject)
            ->view($view, [
                'invoice' => $this->invoice,
                'level' => $this->level,
            ]);
    }

    private function getSubject(): string
    {
        return match ($this->level) {
            'friendly' => 'Friendly Reminder: Invoice #' . $this->invoice->invoice_number,
            'warning' => 'Payment Reminder: Invoice #' . $this->invoice->invoice_number,
            'final_notice' => 'Final Notice: Invoice #' . $this->invoice->invoice_number,
            default => 'Invoice Reminder #' . $this->invoice->invoice_number,
        };
    }

    /**
     * SAFE VIEW RESOLUTION (prevents queue crashes)
     */
    private function resolveView(): string
    {
        $view = match ($this->level) {
            'friendly' => 'emails.reminders.polite',
            'warning' => 'emails.reminders.warning',
            'final_notice' => 'emails.reminders.final',
            default => 'emails.reminders.polite',
        };

        // 🔒 fallback protection
        if (!View::exists($view)) {
            return 'emails.reminders.polite';
        }

        return $view;
    }

    public function toArray($notifiable): array
    {
        return [
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'level' => $this->level,
            'message' => match ($this->level) {
                'friendly' => 'Friendly reminder sent',
                'warning' => 'Payment warning sent',
                'final_notice' => 'Final overdue notice sent',
                default => 'Invoice reminder sent',
            },
        ];
    }
}