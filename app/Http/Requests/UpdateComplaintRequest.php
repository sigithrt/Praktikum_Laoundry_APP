<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('orders.create');
    }

    public function rules(): array
    {
        return [
            'status'     => ['required', 'string', Rule::in(['open', 'investigating', 'resolved', 'rejected'])],
            'resolution' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
