<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends Model
{
    use HasFactory;

    public const STATUS_LABELS = [
        'open'          => 'Terbuka',
        'investigating' => 'Investigasi',
        'resolved'      => 'Selesai / Disetujui',
        'rejected'      => 'Ditolak',
    ];

    protected $fillable = [
        'order_id',
        'order_item_id',
        'description',
        'status',
        'resolution',
        'photo_path',
        'handled_by',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
