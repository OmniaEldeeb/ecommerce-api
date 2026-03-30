<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'user_id',
        'payment_number',
        'method',
        'status',
        'amount',
        'transaction_id',
        'payment_details',
        'paid_at',
    ];

    protected $casts = [
        'amount'          => 'decimal:2',
        'paid_at'         => 'datetime',
        'payment_details' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Generate unique payment number
    public static function generatePaymentNumber()
    {
        $date   = now()->format('Ymd');
        $latest = self::whereDate('created_at', today())->count() + 1;
        return 'PAY-' . $date . '-' . str_pad($latest, 4, '0', STR_PAD_LEFT);
    }

    public function getIsPaidAttribute()
    {
        return $this->status === 'completed';
    }
}