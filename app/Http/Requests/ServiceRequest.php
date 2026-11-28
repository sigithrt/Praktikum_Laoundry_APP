<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && ($user->isOwner() || $user->isAdminCabang());
    }

    public function rules(): array
    {
        $serviceId = $this->route('service')?->id ?? $this->route('service');

        return [
            'category_id' => ['required', 'exists:service_categories,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('services', 'code')->ignore($serviceId)],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:20'],
            'base_price' => ['required', 'integer', 'min:0'],
            'minimum_quantity' => ['required', 'numeric', 'min:0.001'],
            'quantity_step' => ['required', 'numeric', 'min:0.001'],
            'estimated_hours' => ['required', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori layanan wajib dipilih.',
            'category_id.exists' => 'Kategori layanan tidak valid.',
            'code.required' => 'Kode layanan wajib diisi.',
            'code.unique' => 'Kode layanan sudah digunakan.',
            'name.required' => 'Nama layanan wajib diisi.',
            'unit.required' => 'Satuan hitung wajib diisi (misal: kg, pcs).',
            'base_price.required' => 'Harga dasar pusat wajib diisi.',
            'base_price.integer' => 'Harga dasar harus berupa bilangan bulat rupiah.',
            'base_price.min' => 'Harga dasar tidak boleh negatif.',
        ];
    }
}
