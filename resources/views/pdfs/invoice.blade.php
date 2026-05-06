<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            color: #333;
        }

        .header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .title {
            font-size: 24px;
            font-weight: bold;
        }

        .section {
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table th, table td {
            border: 1px solid #ddd;
            padding: 8px;
        }

        table th {
            background: #f5f5f5;
            text-align: left;
        }

        .total {
            text-align: right;
            margin-top: 20px;
            font-size: 16px;
        }

        .total strong {
            font-size: 18px;
        }
    </style>
</head>
<body>

<div class="header">
    <div>
        <div class="title">INVOICE</div>
        <p>#{{ $invoice->invoice_number }}</p>
    </div>

    <div>
        <strong>{{ $company->name }}</strong><br>
        {{ $company->email }}
    </div>
</div>

<div class="section">
    <strong>Bill To:</strong><br>
    {{ $client->name }}<br>
    {{ $client->email }}
</div>

<table>
    <thead>
        <tr>
            <th>Description</th>
            <th>Qty</th>
            <th>Unit Price</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $item)
        <tr>
            <td>{{ $item->description }}</td>
            <td>{{ $item->qty }}</td>
            <td>{{ $item->price }}</td>
            <td>{{ $item->qty * $item->price }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<div class="total">
    <p>Subtotal: {{ $invoice->subtotal }}</p>
    <p>Tax: {{ $invoice->tax }}</p>
    <p><strong>Total: {{ $invoice->total }}</strong></p>
</div>

</body>
</html>