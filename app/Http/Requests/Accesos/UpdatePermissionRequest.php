<?php

namespace App\Http\Requests\Accesos;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $permissionId = $this->route('permiso')?->id ?? $this->route('permiso');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'slug' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('permissions', 'slug')->ignore($permissionId)],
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
