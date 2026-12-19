<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Services\BranchContext;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasRole(['owner', 'admin_cabang', 'kasir', 'operator']);
    }

    public function view(User $user, Order $order): bool
    {
        return $this->viewAny($user) && $this->belongsToActiveBranch($user, $order);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasRole(['owner', 'admin_cabang', 'kasir']);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->create($user) && $this->belongsToActiveBranch($user, $order);
    }

    public function recordPayment(User $user, Order $order): bool
    {
        return $this->create($user) && $this->belongsToActiveBranch($user, $order);
    }

    private function belongsToActiveBranch(User $user, Order $order): bool
    {
        if (! $user->hasBranchAccess($order->branch_id)) {
            return false;
        }

        $activeBranchId = app(BranchContext::class)->getActiveBranchId();

        return $activeBranchId === null || $order->branch_id === $activeBranchId;
    }
}
