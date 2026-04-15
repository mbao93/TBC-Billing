<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpvPurchase extends Model
{
    protected $fillable = [
        'user_id',
        'content_category_id',
        'content_id',
        'payment_id',
        'access_starts_at',
        'access_expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'access_starts_at' => 'datetime',
            'access_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function contentCategory(): BelongsTo
    {
        return $this->belongsTo(ContentCategory::class);
    }

    public function isAccessActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if (!$this->access_starts_at || !$this->access_expires_at) {
            return false;
        }

        return now()->between($this->access_starts_at, $this->access_expires_at);
    }
}
