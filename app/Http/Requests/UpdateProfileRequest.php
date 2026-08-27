<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $isPaciente = $user && $user->hasRole('paciente') && $user->paciente !== null;

        if ($isPaciente) {
            $pacienteId = $user->paciente->id;

            return [
                'nombres' => ['sometimes', 'string', 'max:100'],
                'apellidos' => ['sometimes', 'string', 'max:100'],
                'fecha_nacimiento' => ['sometimes', 'date'],
                'genero' => ['sometimes', 'in:M,F'],
                'dui' => ['sometimes', 'nullable', 'string', 'max:20', Rule::unique('pacientes', 'dui')->ignore($pacienteId)],
                'telefono' => ['sometimes', 'nullable', 'string', 'max:20'],
                'email' => [
                    'sometimes',
                    'email',
                    'max:100',
                    Rule::unique('users', 'email')->ignore($user->id),
                    Rule::unique('pacientes', 'email')->ignore($pacienteId),
                ],
                'password' => ['sometimes', 'nullable', 'string', 'min:8'],
                'direccion' => ['sometimes', 'nullable', 'string'],
            ];
        }

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
        ];
    }
}
