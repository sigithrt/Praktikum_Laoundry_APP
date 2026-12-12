<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CloseCashSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isOwner() || $user->isAdminCabang() || $user->isKasir());
    }

    public function rules(): array
    {
        return [
            'actual_cash' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'actual_cash.required' => 'Kas fisik aktual wajib diisi.',
            'actual_cash.integer'  => 'Kas fisik harus berupa bilangan bulat (Rupiah).',
            'actual_cash.min'      => 'Kas fisik tidak boleh negatif.',
        ];
    }
}
