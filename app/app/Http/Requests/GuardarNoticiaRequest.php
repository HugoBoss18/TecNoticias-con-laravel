<?php

namespace App\Http\Requests;

use App\Support\LimpiadorHtml;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

// Publicador de una sola pantalla: lo usan la vista previa (sin guardar) y el guardado atómico
class GuardarNoticiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // El acceso lo controla el middleware 'auth'
    }

    // Los pies de las fotos ya guardadas llegan como JSON: [{ "id_foto": 1, "pie": "..." }]
    protected function prepareForValidation(): void
    {
        $pies = $this->input('pies_existentes');

        if (is_string($pies) && $pies !== '') {
            $lista = json_decode($pies, true);
            $this->merge(['pies_existentes' => is_array($lista) ? $lista : 'invalido']);
        }
    }

    public function rules(): array
    {
        return [
            'id_noticia'   => ['nullable', 'integer', 'exists:tec_noticias,id_noticia'],
            // La columna legacy es varchar(100)
            'titulo'       => ['required', 'string', 'max:100'],
            'introduccion' => ['nullable', 'string', 'max:5000'],
            // La columna legacy es TEXT (máx. 65,535 bytes)
            'contenido'    => ['required', 'string', 'max:60000', $this->conTexto()],
            'fecha'        => ['required', 'date_format:Y-m-d'],
            'destacada'    => ['nullable', 'boolean'],

            'edicion'      => ['nullable', 'string', 'max:60'],
            'redaccion'    => ['nullable', 'string', 'max:60'],
            'fotografia'   => ['nullable', 'string', 'max:60'],
            'webmaster'    => ['nullable', 'string', 'max:60'],

            // Imágenes nuevas: solo llegan al publicar
            'files'        => ['nullable', 'array', 'max:20'],
            'files.*'      => ['file', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:10240', 'dimensions:max_width=10000,max_height=10000'],
            'pies'         => ['nullable', 'array'],
            'pies.*'       => ['nullable', 'string', 'max:255'],

            'pies_existentes'           => ['nullable', 'array', 'max:500'],
            'pies_existentes.*.id_foto' => ['required', 'integer'],
            'pies_existentes.*.pie'     => ['nullable', 'string', 'max:255'],
        ];
    }

    // El contenido debe tener texto visible, no solo etiquetas, espacios o código que el filtro elimina
    private function conTexto(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar): void {
            $texto = html_entity_decode(strip_tags(LimpiadorHtml::limpiar((string) $valor)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if (preg_replace('/[\s\x{00A0}\x{200B}]+/u', '', $texto) === '') {
                $fallar('Falta capturar el contenido de la noticia.');
            }
        };
    }

    public function messages(): array
    {
        return [
            'id_noticia.integer'  => 'La noticia que intentas editar no es válida.',
            'id_noticia.exists'   => 'La noticia que intentas editar ya no existe.',
            'titulo.required'     => 'Falta capturar el título de la noticia.',
            'titulo.max'          => 'El título no puede pasar de 100 caracteres.',
            'introduccion.max'    => 'La introducción es demasiado larga.',
            'contenido.required'  => 'Falta capturar el contenido de la noticia.',
            'contenido.max'       => 'El contenido es demasiado largo.',
            'fecha.required'      => 'Falta capturar la fecha de la noticia.',
            'fecha.date_format'   => 'La fecha no es válida.',
            'destacada.boolean'   => 'El valor de "Noticia Principal" no es válido.',

            'edicion.max'         => 'Cada dato de redacción puede tener máximo 60 caracteres.',
            'redaccion.max'       => 'Cada dato de redacción puede tener máximo 60 caracteres.',
            'fotografia.max'      => 'Cada dato de redacción puede tener máximo 60 caracteres.',
            'webmaster.max'       => 'Cada dato de redacción puede tener máximo 60 caracteres.',

            'files.array'         => 'Las imágenes no se recibieron correctamente.',
            'files.max'           => 'Puedes agregar máximo 20 imágenes nuevas por publicación.',
            'files.*.file'        => 'Una de las imágenes no se recibió correctamente.',
            'files.*.uploaded'    => 'Una de las imágenes no se pudo subir (puede ser demasiado pesada).',
            'files.*.mimetypes'   => 'Solo se permiten imágenes JPG, PNG, GIF o WEBP.',
            'files.*.max'         => 'Cada imagen puede pesar máximo 10 MB.',
            'files.*.dimensions'  => 'Una de las imágenes es demasiado grande (máximo 10,000 px por lado).',
            'pies.array'          => 'Los pies de foto no se recibieron correctamente.',
            'pies.*.string'       => 'Los pies de foto no se recibieron correctamente.',
            'pies.*.max'          => 'El pie de foto puede tener máximo 255 caracteres.',

            'pies_existentes.array'              => 'Los pies de foto no se recibieron correctamente.',
            'pies_existentes.max'                => 'Los pies de foto no se recibieron correctamente.',
            'pies_existentes.*.id_foto.required' => 'Los pies de foto no se recibieron correctamente.',
            'pies_existentes.*.id_foto.integer'  => 'Los pies de foto no se recibieron correctamente.',
            'pies_existentes.*.pie.string'       => 'Los pies de foto no se recibieron correctamente.',
            'pies_existentes.*.pie.max'          => 'El pie de foto puede tener máximo 255 caracteres.',

            // Cualquier otro dato con formato incorrecto (no debería pasar desde el formulario)
            '*.string'            => 'Uno de los datos enviados no es válido.',
        ];
    }
}
