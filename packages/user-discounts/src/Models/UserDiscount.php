<?php

namespace Acme\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class UserDiscount extends Model
{
    protected $fillable = [
        'user_id',
        'discount_id',
        'used_count',
        'usage_cap',
        'assigned_at',
        'revoked_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'revoked_at'  => 'datetime',
    ];

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    public function user()
    {
        return $this->belongsTo(config('auth.providers.users.model'));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function isRevoked(): bool
    {
        return !is_null($this->revoked_at);
    }

    public function canBeUsed(): bool
    {
        if ($this->usage_cap === null) {
            return true;
        }

        return $this->used_count < $this->usage_cap;
    }
}
