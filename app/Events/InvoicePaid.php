<?php

namespace App\Events;

use App\Models\Invoice;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InvoicePaid implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Invoice $invoice;

    /**
     * Create a new event instance.
     */
    public function __construct(Invoice $invoice)
    {
        $this->invoice = $invoice;
    }

    /**
     * Broadcast only to the owning company (SAAS isolation)
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('company.' . $this->invoice->company_id),
        ];
    }

    /**
     * Event payload sent to frontend
     */
    public function broadcastWith(): array
    {
        return [
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'total' => $this->invoice->total,
            'status' => $this->invoice->status,
            'paid_at' => $this->invoice->paid_at,
        ];
    }

    /**
     * Event name in frontend
     */
    public function broadcastAs(): string
    {
        return 'invoice.paid';
    }
}