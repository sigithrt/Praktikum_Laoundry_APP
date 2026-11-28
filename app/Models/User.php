<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'user_branch')
            ->withPivot('is_default')
            ->withTimestamps();
    }

    public function isOwner(): bool
    {
        return $this->role?->name === 'owner';
    }

    public function isAdminCabang(): bool
    {
        return $this->role?->name === 'admin_cabang';
    }

    public function isKasir(): bool
    {
        return $this->role?->name === 'kasir';
    }

    public function isOperator(): bool
    {
        return $this->role?->name === 'operator';
    }

    public function hasRole(string|array $roles): bool
    {
        if (is_array($roles)) {
            return in_array($this->role?->name, $roles, true);
        }

        return $this->role?->name === $roles;
    }

    public function hasBranchAccess(Branch|int $branch): bool
    {
        $branchId = $branch instanceof Branch ? $branch->id : (int) $branch;

        if ($this->isOwner()) {
            return Branch::where('id', $branchId)->where('is_active', true)->exists();
        }

        return $this->branches()
            ->where('branches.id', $branchId)
            ->where('branches.is_active', true)
            ->exists();
    }

    public function defaultBranch(): ?Branch
    {
        $default = $this->branches()
            ->wherePivot('is_default', true)
            ->where('branches.is_active', true)
            ->first();

        if ($default) {
            return $default;
        }

        $first = $this->branches()
            ->where('branches.is_active', true)
            ->first();

        if ($first) {
            return $first;
        }

        if ($this->isOwner()) {
            return Branch::where('is_active', true)->first();
        }

        return null;
    }

    public function accessibleBranches(): Collection
    {
        if ($this->isOwner()) {
            return Branch::where('is_active', true)->orderBy('name')->get();
        }

        return $this->branches()->where('branches.is_active', true)->orderBy('name')->get();
    }
}
