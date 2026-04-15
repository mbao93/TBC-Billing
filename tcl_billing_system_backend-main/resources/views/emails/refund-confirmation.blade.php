<p>Hello {{ $refund->payment?->user?->full_name ?? 'User' }},</p>
<p>Your refund request has been processed.</p>
<p><strong>Status:</strong> {{ strtoupper($refund->status) }}</p>
<p><strong>Amount:</strong> {{ $refund->payment?->currency ?? 'TZS' }} {{ number_format($refund->amount, 2) }}</p>
<p><strong>Payment ID:</strong> {{ $refund->payment_id }}</p>
