<?php

namespace App\Http\Requests\Accesos;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $menuId = $this->route('menu')?->id ?? $this->route('menu');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'slug' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('menus', 'slug')->ignore($menuId)],
            'route' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:100'],
            'type' => ['sometimes', 'required', Rule::in(['link', 'header', 'divider', 'dropdown', 'detail'])],
            'parent_id' => ['nullable', 'integer', 'exists:menus,id'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del menú es obligatorio.',
            'slug.required' => 'El slug del menú es obligatorio.',
            'slug.unique' => 'Ya existe un menú con este identificador (slug).',
            'type.in' => 'El tipo de menú no es válido.',
            'parent_id.exists' => 'El menú padre seleccionado no existe.',
        ];
    }
}
