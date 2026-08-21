<?php

namespace App\Http\Requests\Accesos;

use Illuminate\Foundation\Http\FormRequest;

class AssignRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role_ids' => ['present', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'role_ids.present' => 'Debe enviar la lista de roles a asignar.',
            'role_ids.*.exists' => 'Uno o más roles seleccionados no existen.',
        ];
    }
}
