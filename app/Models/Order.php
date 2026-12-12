<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory, BelongsToBranch;

    protected $fillable = [
        'branch_id',
        'customer_id',
        'order_number',
        'received_at',
        'estimated_completion_at',
        'status',
        'payment_status',
        'subtotal',
        'discount_amount',
        'additional_fee',
        'total_amount',
        'paid_amount',
        'notes',
        'created_by',
        'cancelled_at',
        'cancel_reason',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'estimated_completion_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'subtotal' => 'integer',
        'discount_amount' => 'integer',
        'additional_fee' => 'integer',
        'total_amount' => 'integer',
        'paid_amount' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function remainingAmount(): int
    {
        return max(0, (int) $this->total_amount - (int) $this->paid_amount);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
