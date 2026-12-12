<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpenCashSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isOwner() || $user->isAdminCabang() || $user->isKasir());
    }

    public function rules(): array
    {
        return [
            'opening_cash' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'opening_cash.required' => 'Kas awal wajib diisi.',
            'opening_cash.integer'  => 'Kas awal harus berupa bilangan bulat (Rupiah).',
            'opening_cash.min'      => 'Kas awal tidak boleh negatif.',
        ];
    }
}
