<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Filtros de búsqueda que usan el portal y el panel
class BuscarNoticiasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El acceso al panel lo controla el middleware 'auth' de la ruta
    }

    public function rules(): array
    {
        return [
            'texto'  => ['nullable', 'string', 'max:100'],
            'desde'  => ['nullable', 'date_format:Y-m-d'],
            'hasta'  => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('desde'), 'after_or_equal:desde')],
            'offset' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'estado' => ['nullable', 'in:0,1'], // Solo lo usa el panel
        ];
    }

    public function messages(): array
    {
        return [
            'hasta.after_or_equal' => 'La fecha "Hasta" no puede ser anterior a la fecha "Desde".',
            'desde.date_format'    => 'La fecha "Desde" no es válida.',
            'hasta.date_format'    => 'La fecha "Hasta" no es válida.',
            'texto.max'            => 'El texto de búsqueda es demasiado largo.',
            'estado.in'            => 'El estado seleccionado no es válido.',
        ];
    }
}
