<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $receipt->receipt_number }}</title>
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
        <h1>Nyumbani App – Receipt</h1>
        <p>Receipt #{{ $receipt->receipt_number }} &nbsp;|&nbsp; Date: {{ $receipt->issued_at?->format('d M Y H:i') ?? '-' }}</p>
    </div>
    <table>
        <tr><th>Description</th><th class="text-right">Amount</th></tr>
        <tr>
            <td>Payment received</td>
            <td class="text-right">{{ $receipt->currency }} {{ number_format($receipt->amount, 2) }}</td>
        </tr>
    </table>
    @if($receipt->payment)
        <p class="mt-4">Payment ID: {{ $receipt->payment->id }} &nbsp;|&nbsp; Invoice: {{ $receipt->invoice?->invoice_number ?? '-' }}</p>
    @endif
    <p class="mt-4">Thank you for your payment.</p>
</body>
</html>
