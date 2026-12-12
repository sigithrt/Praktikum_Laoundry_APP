<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isOwner() || $user->isAdminCabang() || $user->isKasir());
    }

    public function rules(): array
    {
        return [
            'payment_method_id' => [
                'required',
                'integer',
                Rule::exists('payment_methods', 'id')->where('is_active', true),
            ],
            'amount'           => ['required', 'integer', 'min:1'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'idempotency_key'  => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method_id.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method_id.exists'   => 'Metode pembayaran tidak ditemukan atau nonaktif.',
            'amount.required'            => 'Nominal pembayaran wajib diisi.',
            'amount.integer'             => 'Nominal pembayaran harus berupa angka bulat (Rupiah).',
            'amount.min'                 => 'Nominal pembayaran minimal Rp 1.',
            'idempotency_key.required'   => 'Kunci idempotensi wajib disertakan.',
        ];
    }
}
