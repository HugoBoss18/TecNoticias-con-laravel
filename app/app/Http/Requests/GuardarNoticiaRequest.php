<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Paso 1 del publicador: datos principales de la noticia
class GuardarNoticiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El acceso lo controla el middleware 'auth'
    }

    public function rules(): array
    {
        return [
            // La columna legacy es varchar(100); se ampliará más adelante
            'titulo'       => ['required', 'string', 'max:100'],
            'introduccion' => ['nullable', 'string', 'max:5000'],
            // La columna legacy es TEXT (máx. 65,535 bytes); se ampliará más adelante
            'contenido'    => ['nullable', 'string', 'max:60000'],
            'fecha'        => ['required', 'date_format:Y-m-d'],
            'destacada'    => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required'   => 'Falta capturar el título de la noticia.',
            'titulo.max'        => 'El título no puede pasar de 100 caracteres.',
            'introduccion.max'  => 'La introducción es demasiado larga.',
            'contenido.max'     => 'El contenido es demasiado largo.',
            'fecha.required'    => 'Falta capturar la fecha de la noticia.',
            'fecha.date_format' => 'La fecha no es válida.',
        ];
    }
}
