<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Advert extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'format',
        'size_bytes',
        'comment',
        'status',
        'pricing_rule_id',
        'payment_id',
        'media_url',
        'published_at',
        'expires_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'metadata' => 'array',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pricingRule(): BelongsTo
    {
        return $this->belongsTo(PricingRule::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if (!$this->published_at || !$this->expires_at) {
            return false;
        }

        return now()->between($this->published_at, $this->expires_at);
    }
}
