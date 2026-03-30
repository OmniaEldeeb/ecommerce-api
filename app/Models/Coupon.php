<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'type',
        'value',
        'minimum_order',
        'usage_limit',
        'max_uses_per_user',
        'used_count',
        'is_active',
        'expires_at',
    ];

    protected $casts = [
        'value'             => 'decimal:2',
        'minimum_order'     => 'decimal:2',
        'usage_limit'       => 'integer',
        'max_uses_per_user' => 'integer',
        'used_count'        => 'integer',
        'is_active'         => 'boolean',
        'expires_at'        => 'datetime',
    ];

    public function usage()
    {
        return $this->hasMany(CouponUsage::class);
    }

    // Is coupon valid?
    public function getIsValidAttribute()
    {
        if (!$this->is_active) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) return false;
        return true;
    }

    // Calculate discount amount
    public function calculateDiscount($orderTotal)
    {
        if (!$this->is_valid) return 0;
        if ($orderTotal < $this->minimum_order) return 0;

        if ($this->type === 'percentage') {
            return round($orderTotal * ($this->value / 100), 2);
        }

        // Fixed discount cannot exceed order total
        return min($this->value, $orderTotal);
    }
}