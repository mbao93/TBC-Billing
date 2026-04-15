<p>Hello {{ $subscription->user?->full_name ?? 'User' }},</p>
<p>Your subscription is expiring soon.</p>
<p><strong>Ends on:</strong> {{ $subscription->end_date?->format('d M Y') }}</p>
<p>Please renew to continue access.</p>
