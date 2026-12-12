<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeItemStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isOwner() || $user->isAdminCabang() || $user->isOperator());
    }

    public function rules(): array
    {
        return [
            'to_status' => [
                'required',
                'string',
                Rule::in([
                    'received',
                    'washing',
                    'drying',
                    'ironing',
                    'finishing',
                    'quality_check',
                    'ready',
                    'problem',
                ]),
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'to_status.required' => 'Status tujuan wajib dipilih.',
            'to_status.in'       => 'Status tujuan tidak valid.',
            'note.max'           => 'Catatan maksimal 500 karakter.',
        ];
    }
}
