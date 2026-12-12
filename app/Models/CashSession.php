<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    use HasFactory, BelongsToBranch;

    protected $fillable = [
        'branch_id',
        'user_id',
        'opened_at',
        'closed_at',
        'opening_cash',
        'expected_cash',
        'actual_cash',
        'difference_amount',
        'status',
    ];

    protected $casts = [
        'opened_at'         => 'datetime',
        'closed_at'         => 'datetime',
        'opening_cash'      => 'integer',
        'expected_cash'     => 'integer',
        'actual_cash'       => 'integer',
        'difference_amount' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /**
     * Hitung total pembayaran tunai yang valid pada sesi kas ini.
     */
    public function totalValidCashPayments(): int
    {
        return (int) Payment::withoutBranchScope()
            ->where('cash_session_id', $this->id)
            ->where('status', 'valid')
            ->whereHas('paymentMethod', fn ($q) => $q->where('type', 'cash'))
            ->sum('amount');
    }

    public function runningExpectedCash(): int
    {
        return (int) $this->opening_cash + $this->totalValidCashPayments();
    }
}
