<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        .header { margin-bottom: 24px; }
        .header h1 { margin: 0; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f5f5f5; }
        .text-right { text-align: right; }
        .mt-4 { margin-top: 24px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Nyumbani App – Invoice</h1>
        <p>Invoice #{{ $invoice->invoice_number }} &nbsp;|&nbsp; Issued: {{ $invoice->issued_at?->format('d M Y') ?? '-' }}</p>
    </div>
    <table>
        <tr><th>Bill To</th><th>Details</th></tr>
        <tr>
            <td>
                @if($invoice->user)
                    {{ $invoice->user->full_name }}<br>
                    {{ $invoice->user->email }}<br>
                    @if($invoice->billingProfile?->phone_number) {{ $invoice->billingProfile->phone_number }} @endif
                @else
                    —
                @endif
            </td>
            <td>
                Amount: {{ $invoice->currency }} {{ number_format($invoice->amount, 2) }}<br>
                Status: {{ strtoupper($invoice->status) }}<br>
                Due: {{ $invoice->due_date?->format('d M Y') ?? '-' }}
            </td>
        </tr>
    </table>
    <p class="mt-4">Thank you for your payment.</p>
</body>
</html>
