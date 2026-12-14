<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbandonedCart extends Model
{
    protected $fillable = [
        'user_id',
        'session_id',
        'student_name',
        'student_email',
        'student_phone',
        'billing_address',
        'payment_method',
        'sender_number',
        'transaction_reference',
        'cart_items',
        'cart_total',
        'coupon_code',
        'status',
        'recovered_order_id',
        'last_activity_at',
    ];

    protected $casts = [
        'cart_items' => 'array',
        'cart_total' => 'decimal:2',
        'last_activity_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recoveredOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'recovered_order_id');
    }
}
