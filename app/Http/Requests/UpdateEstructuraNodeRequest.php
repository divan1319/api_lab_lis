<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEstructuraNodeRequest extends FormRequest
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
            'nombre' => ['required', 'string', 'max:150'],
            'orden' => ['integer'],
            'tipo' => ['required', Rule::in(['seccion', 'parametro'])],
            'activo' => ['boolean'],
            'config' => ['nullable', 'array'],
            'config.unidad_medida' => ['nullable', 'string'],
            'config.tipo_dato' => ['nullable', 'string', Rule::in(['numerico', 'texto', 'booleano', 'seleccion', 'formula'])],
            'config.opciones_seleccion' => ['nullable', 'array'],
            'config.formula' => ['nullable', 'string'],
            'config.decimales' => ['nullable', 'integer'],
            'config.rango_referencia_texto' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.string' => 'El nombre debe ser una cadena de texto',
            'nombre.max' => 'El nombre no debe exceder los 150 caracteres',
            'orden.integer' => 'El orden debe ser un número entero',
            'tipo.string' => 'El tipo debe ser una cadena de texto',
            'tipo.in' => 'El tipo debe ser seccion o parametro',
            'activo.boolean' => 'El activo debe ser un booleano',
            'config.unidad_medida.string' => 'La unidad de medida debe ser una cadena de texto',
            'config.tipo_dato.string' => 'El tipo de dato debe ser una cadena de texto',
            'config.tipo_dato.in' => 'El tipo de dato debe ser numerico, texto, booleano, seleccion o formula',
            'config.opciones_seleccion.array' => 'Las opciones de selección deben ser un array',
            'config.formula.string' => 'La fórmula debe ser una cadena de texto',
            'config.decimales.integer' => 'Los decimales deben ser un número entero',
            'config.rango_referencia_texto.string' => 'El rango de referencia debe ser una cadena de texto',
        ];
    }
}
