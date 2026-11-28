<?php

namespace App\Services;

use App\Models\Branch;

class BranchContext
{
    public const SESSION_KEY = 'active_branch_id';

    protected ?Branch $cachedBranch = null;

    public function getActiveBranchId(): ?int
    {
        $id = session(self::SESSION_KEY);

        return $id !== null ? (int) $id : null;
    }

    public function getActiveBranch(): ?Branch
    {
        $id = $this->getActiveBranchId();

        if (! $id) {
            $this->cachedBranch = null;
            return null;
        }

        if ($this->cachedBranch && $this->cachedBranch->id === $id) {
            return $this->cachedBranch;
        }

        $branch = Branch::where('id', $id)->where('is_active', true)->first();

        $this->cachedBranch = $branch;

        return $branch;
    }

    public function setActiveBranch(Branch|int $branch): void
    {
        $id = $branch instanceof Branch ? $branch->id : (int) $branch;

        session([self::SESSION_KEY => $id]);

        $this->cachedBranch = $branch instanceof Branch ? $branch : Branch::find($id);
    }

    public function clearActiveBranch(): void
    {
        session()->forget(self::SESSION_KEY);
        $this->cachedBranch = null;
    }

    public function hasActiveBranch(): bool
    {
        return $this->getActiveBranch() !== null;
    }
}
