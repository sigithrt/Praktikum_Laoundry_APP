<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        // Hanya kasir, admin_cabang, dan owner yang bisa membuat order
        return $user && ($user->isOwner() || $user->isAdminCabang() || $user->isKasir());
    }

    public function rules(): array
    {
        return [
            'customer_id'        => ['required', 'integer', 'exists:customers,id'],
            'notes'              => ['nullable', 'string', 'max:1000'],
            'discount_amount'    => ['nullable', 'integer', 'min:0'],
            'additional_fee'     => ['nullable', 'integer', 'min:0'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('is_active', true),
            ],
            'items.*.quantity'   => ['required', 'numeric', 'gt:0'],
            'items.*.item_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required'        => 'Pelanggan wajib dipilih.',
            'customer_id.exists'          => 'Pelanggan tidak ditemukan.',
            'discount_amount.integer'     => 'Diskon harus berupa bilangan bulat (Rupiah).',
            'discount_amount.min'         => 'Diskon tidak boleh negatif.',
            'additional_fee.integer'      => 'Biaya tambahan harus berupa bilangan bulat (Rupiah).',
            'additional_fee.min'          => 'Biaya tambahan tidak boleh negatif.',
            'items.required'              => 'Order harus memiliki minimal 1 item layanan.',
            'items.min'                   => 'Order harus memiliki minimal 1 item layanan.',
            'items.*.service_id.required' => 'Layanan wajib dipilih untuk setiap item.',
            'items.*.service_id.exists'   => 'Layanan tidak ditemukan atau sedang nonaktif.',
            'items.*.quantity.required'   => 'Jumlah wajib diisi untuk setiap item.',
            'items.*.quantity.numeric'    => 'Jumlah harus berupa angka.',
            'items.*.quantity.gt'         => 'Jumlah harus lebih dari 0.',
        ];
    }
}
