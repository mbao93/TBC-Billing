<p>Hello {{ $payment->user?->full_name ?? 'User' }},</p>
<p>Your payment was not successful.</p>
<p><strong>Amount:</strong> {{ $payment->currency }} {{ number_format($payment->amount, 2) }}</p>
<p><strong>Payment ID:</strong> {{ $payment->id }}</p>
<p>Please retry the payment or contact support.</p>
