<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoicePdfService
{
    /**
     * Generate PDF for invoice
     */
    public function generate(Invoice $invoice)
    {
        $invoice->load(['client', 'items', 'company']);

        $data = [
            'invoice' => $invoice,
            'client'  => $invoice->client,
            'items'   => $invoice->items,
            'company' => $invoice->company,
        ];

        return Pdf::loadView('pdfs.invoice', $data);
    }

    /**
     * Download PDF directly
     */
    public function download(Invoice $invoice)
    {
        return $this->generate($invoice)
            ->download('invoice-' . $invoice->invoice_number . '.pdf');
    }

    /**
     * Stream PDF in browser
     */
    public function stream(Invoice $invoice)
    {
        return $this->generate($invoice)
            ->stream('invoice-' . $invoice->invoice_number . '.pdf');
    }
}