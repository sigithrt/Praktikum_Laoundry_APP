<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('orders.create');
    }

    public function rules(): array
    {
        return [
            'order_id'      => ['required', 'integer', 'exists:orders,id'],
            'order_item_id' => ['nullable', 'integer', 'exists:order_items,id'],
            'description'   => ['required', 'string', 'max:2000'],
            'photo'         => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required'    => 'Order terkait wajib dipilih.',
            'description.required' => 'Deskripsi komplain wajib diisi.',
            'photo.mimetypes'      => 'Foto hanya boleh berformat JPG, PNG, atau WEBP.',
            'photo.mimes'          => 'Ekstensi foto harus .jpg, .jpeg, .png, atau .webp.',
            'photo.max'            => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
