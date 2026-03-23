<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEstructuraNodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'exists:estructura_examen,id'],
            'nombre' => ['required', 'string', 'max:150'],
            'tipo' => ['required', Rule::in(['seccion', 'parametro'])],
            'activo' => ['boolean'],
            'orden' => ['integer'],
            'config' => ['nullable', 'array'],
            'config.unidad_medida' => ['nullable', 'string'],
            'config.tipo_dato' => [
                'nullable',
                'string',
                Rule::in(['numerico', 'texto', 'booleano', 'seleccion', 'formula']),
            ],
            'config.opciones_seleccion' => ['nullable', 'array'],
            'config.formula' => ['nullable', 'string'],
            'config.decimales' => ['nullable', 'integer'],
            'config.rango_referencia_texto' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del nodo es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 150 caracteres.',
            'tipo.required' => 'El tipo de nodo (seccion o parametro) es obligatorio.',
            'tipo.in' => 'El tipo debe ser seccion o parametro.',
            'parent_id.exists' => 'El nodo padre seleccionado no existe.',
        ];
    }
}
