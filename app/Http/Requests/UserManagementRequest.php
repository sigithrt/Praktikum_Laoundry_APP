<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('users.manage');
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;
        $isUpdate = $userId !== null;

        return [
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password'     => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'role_id'      => ['required', 'integer', 'exists:roles,id'],
            'branch_ids'   => ['required', 'array', 'min:1'],
            'branch_ids.*' => ['required', 'integer', 'exists:branches,id'],
            'is_active'    => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $actor = $this->user();
            if (! $actor || $actor->isOwner()) {
                return;
            }

            // Admin cabang tidak boleh membuat atau mengubah akun menjadi owner
            $targetRole = Role::find($this->input('role_id'));
            if ($targetRole && $targetRole->name === 'owner') {
                $validator->errors()->add('role_id', 'Admin cabang tidak diizinkan menetapkan role Owner.');
            }

            // Admin cabang hanya boleh menetapkan cabang yang dia miliki aksesnya
            $allowedBranchIds = $actor->accessibleBranches()->pluck('id')->all();
            foreach ((array) $this->input('branch_ids', []) as $branchId) {
                if (! in_array((int) $branchId, $allowedBranchIds, true)) {
                    $validator->errors()->add('branch_ids', 'Anda tidak memiliki akses ke salah satu cabang yang dipilih.');
                    break;
                }
            }
        });
    }
}
