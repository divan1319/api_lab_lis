<?php

namespace App\Http\Requests\Accesos;

use Illuminate\Foundation\Http\FormRequest;

class StorePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'unique:permissions,slug'],
            'group' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del permiso es obligatorio.',
            'slug.required' => 'El slug del permiso es obligatorio.',
            'slug.unique' => 'Ya existe un permiso con este identificador (slug).',
        ];
    }
}
