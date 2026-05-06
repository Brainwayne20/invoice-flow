<!DOCTYPE html>
<html>
<head>
    <title>Invoice Reminder</title>
</head>
<body>
    <h2>Friendly Invoice Reminder</h2>

    <p>Hello {{ $invoice->client->name ?? 'Customer' }},</p>

    <p>This is a friendly reminder for your invoice:</p>

    <p>
        <strong>Invoice #:</strong> {{ $invoice->invoice_number }} <br>
        <strong>Due Date:</strong> {{ $invoice->due_date }}
    </p>

    <p>
        Please kindly process your payment when convenient.
    </p>

    <p>Thank you.</p>
</body>
</html>