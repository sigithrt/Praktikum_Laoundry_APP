<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && ($user->isOwner() || $user->isAdminCabang());
    }

    public function rules(): array
    {
        $id = $this->route('payment_method')?->id ?? $this->route('payment_method');

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('payment_methods', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:cash,transfer,qris'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode metode bayar wajib diisi.',
            'code.unique' => 'Kode metode bayar sudah digunakan.',
            'name.required' => 'Nama metode pembayaran wajib diisi.',
            'type.required' => 'Tipe metode bayar wajib dipilih.',
            'type.in' => 'Tipe pembayaran harus: cash, transfer, atau qris.',
        ];
    }
}
