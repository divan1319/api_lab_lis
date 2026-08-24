<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuardarResultadosRequest extends FormRequest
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
        return [
            'resultados' => ['required', 'array', 'min:1'],
            'resultados.*.estructura_examen_id' => ['required', 'integer', 'exists:estructura_examen,id'],
            'resultados.*.valor_resultado' => ['nullable'],
            'resultados.*.alerta_fuera_rango' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resultados.required' => 'La lista de resultados es requerida.',
            'resultados.array' => 'El formato de resultados debe ser un arreglo.',
            'resultados.min' => 'Debe enviar al menos un resultado.',
            'resultados.*.estructura_examen_id.required' => 'El parámetro de examen es requerido.',
            'resultados.*.estructura_examen_id.exists' => 'El parámetro especificado no existe en el catálogo.',
        ];
    }
}
