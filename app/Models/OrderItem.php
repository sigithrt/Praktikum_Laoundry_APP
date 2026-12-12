<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasFactory;

    public const STATUS_LABELS = [
        'received'      => 'Diterima',
        'washing'       => 'Cuci',
        'drying'        => 'Kering',
        'ironing'       => 'Setrika',
        'finishing'     => 'Finishing & Packing',
        'quality_check' => 'Quality Check (QC)',
        'ready'         => 'Siap Diambil',
        'problem'       => 'Kendala / Problem',
    ];

    protected $fillable = [
        'order_id',
        'service_id',
        'service_name_snapshot',
        'unit_snapshot',
        'quantity',
        'unit_price',
        'discount_amount',
        'additional_fee',
        'subtotal',
        'status',
        'item_notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price' => 'integer',
        'discount_amount' => 'integer',
        'additional_fee' => 'integer',
        'subtotal' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ItemStatusHistory::class)->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
