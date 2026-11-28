<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BranchServicePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || (! $user->isOwner() && ! $user->isAdminCabang())) {
            return false;
        }

        $branchId = (int) $this->input('branch_id');
        return $user->hasBranchAccess($branchId);
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'exists:branches,id'],
            'service_id' => ['required', 'exists:services,id'],
            'price' => ['required', 'integer', 'min:0'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => 'Cabang wajib dipilih.',
            'service_id.required' => 'Layanan wajib dipilih.',
            'price.required' => 'Harga khusus cabang wajib diisi.',
            'price.integer' => 'Harga harus berupa angka rupiah bulat.',
            'effective_from.required' => 'Tanggal mulai berlaku wajib diisi.',
            'effective_until.after_or_equal' => 'Tanggal akhir berlaku tidak boleh lebih awal dari tanggal mulai.',
        ];
    }
}
