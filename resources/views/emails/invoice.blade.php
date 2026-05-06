<h2>Invoice Ready</h2>

<p>Hello {{ $invoice->client->name }},</p>

<p>Your invoice #{{ $invoice->invoice_number }} is ready.</p>

<p>Total: {{ $invoice->total }}</p>

<p>Thank you.</p>