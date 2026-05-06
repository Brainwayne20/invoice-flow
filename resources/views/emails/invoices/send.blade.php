@component('mail::message')

# Invoice Ready

Hello {{ $invoice->client->name }},

Your invoice **#{{ $invoice->invoice_number }}** has been generated.

---

### 📊 Invoice Summary

- **Subtotal:** {{ $invoice->subtotal }}
- **Tax:** {{ $invoice->tax }}
- **Total:** {{ $invoice->total }}

---

### 📅 Due Date
{{ $invoice->due_date }}

@component('mail::button', ['url' => url('/invoices/' . $invoice->id)])
View Invoice
@endcomponent

Thanks,<br>
{{ $invoice->company->name }}

@endcomponent