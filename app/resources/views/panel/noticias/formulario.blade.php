@extends('panel.layout')

@section('titulo', $modo === 'editar' ? 'Editar Noticia' : 'Publicar Noticia')
@section('clase_body', 'publicar-page')
@section('clase_main', 'publicar-main')

@push('scripts_previos')
    <script src="{{ asset('assets/vendor/tinymce/tinymce.min.js') }}"></script>
@endpush

@push('estilos')
    <link rel="stylesheet" href="{{ asset('assets/vendor/fancybox/fancybox.css') }}" />
    <style>
        /* Contenido pegado desde Word/otros sitios: que no rompa el ancho en celular */
        .preview-article .article-body { overflow-wrap: break-word; }
        .preview-article .article-body table { display: block; max-width: 100%; overflow-x: auto; }
        .preview-article .article-body iframe,
        .preview-article .article-body video { max-width: 100%; }
        .preview-carousel-note { margin-top: 40px; color: var(--text-muted); font-style: italic; }
        .images-error:empty { display: none; }

        /* Al editar hay dos botones a la derecha: en celular se apilan */
        @media (max-width: 639px) {
            .publish-actions-right { display: grid; gap: 8px; }
        }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('assets/vendor/fancybox/fancybox.umd.js') }}"></script>
    <script src="{{ asset('assets/js/publicador.js') }}"></script>
@endpush

@section('contenido')
    {{-- Datos para publicador.js (JSON escapado por @json) --}}
    <script type="application/json" id="publicador-datos">@json($datos)</script>

    {{-- IDs distintos a los de publicar.php de producción para que admin.js no intervenga --}}
    <form id="form_publicar" class="publish-layout" enctype="multipart/form-data" novalidate>

        <section class="publish-card content-card" aria-labelledby="redactar-titulo">
            <h2 id="redactar-titulo" class="serif-title dark">{{ $modo === 'editar' ? 'Editar noticia' : 'Redactar noticia' }}</h2>

            <div class="content-fields">
                <div class="search-group titulo-field">
                    <label for="titulo">Título de la noticia:</label>
                    <input type="text" id="titulo" name="titulo" maxlength="100" value="{{ $noticia->titulo }}" />
                    <span class="field-error" id="titulo-error"></span>
                </div>
                <div class="search-group fecha-field">
                    <label for="fecha">Fecha:</label>
                    <input type="date" id="fecha" name="fecha" value="{{ $noticia->fecha !== '0000-00-00' ? $noticia->fecha : '' }}" />
                    <span class="field-error" id="fecha-error"></span>
                </div>
            </div>

            <div class="search-group">
                <label for="introduccion">Introducción (Resumen breve para la tarjeta principal):</label>
                <textarea id="introduccion" name="introduccion" rows="3">{{ $noticia->introduccion }}</textarea>
            </div>

            <div class="search-group content-editor-field">
                <label for="contenido">Contenido Completo:</label>
                <textarea id="contenido" name="contenido" rows="15">{{ $contenido }}</textarea>
                <span class="field-error" id="contenido-error"></span>
            </div>

            <label class="featured-check" for="destacada">
                <input type="checkbox" id="destacada" name="destacada" value="1" {{ (int) $noticia->destacada === 1 ? 'checked' : '' }} />
                <span>Marcar como Noticia Principal (Slider del Inicio)</span>
            </label>
        </section>

        <div class="publish-right-column">
            <section class="publish-card images-card" aria-labelledby="imagenes-titulo">
                <h2 id="imagenes-titulo" class="serif-title dark">Imágenes</h2>

                <div id="zona_imagenes" class="upload-zone" role="button" tabindex="0" aria-label="Seleccionar o arrastrar imágenes">
                    <input type="file" id="archivos_imagenes" multiple accept="image/jpeg,image/png,image/gif,image/webp" hidden />
                    <div class="upload-content">
                        <h3>Seleccionar Imágenes</h3>
                        <p>Arrastra y suelta tus imágenes aquí</p>
                        <span>JPG / PNG / GIF / WEBP (máx. 10 MB cada una, hasta 20)</span>
                        <br />
                        <button type="button" class="btn-primary upload-select-btn" id="btn_elegir_imagenes">Elegir imágenes</button>
                    </div>
                </div>
                <span class="field-error images-error" id="imagenes-error"></span>

                <div id="cuadricula_imagenes" class="image-thumbnail-grid" aria-live="polite" hidden></div>
                <button type="button" id="btn_ver_mas" class="btn-light images-expand-btn" hidden>Ver más</button>
            </section>

            <section class="publish-card writing-card" aria-labelledby="redaccion-titulo">
                <h2 id="redaccion-titulo" class="serif-title dark">Datos de redacción</h2>

                <label class="default-check" for="usar_defaults">
                    <input type="checkbox" id="usar_defaults" />
                    <span>Autocompletar con mis datos predeterminados</span>
                </label>

                <div class="writing-grid" style="margin-top: 16px;">
                    <div class="search-group">
                        <label for="edicion">Edición:</label>
                        <input type="text" id="edicion" name="edicion" maxlength="60" value="{{ $noticia->edicion }}" />
                    </div>
                    <div class="search-group">
                        <label for="redaccion">Redacción:</label>
                        <input type="text" id="redaccion" name="redaccion" maxlength="60" value="{{ $noticia->redaccion }}" />
                    </div>
                    <div class="search-group">
                        <label for="fotografia">Fotografía:</label>
                        <input type="text" id="fotografia" name="fotografia" maxlength="60" value="{{ $noticia->fotografia }}" />
                    </div>
                    <div class="search-group">
                        <label for="webmaster">Webmaster:</label>
                        <input type="text" id="webmaster" name="webmaster" maxlength="60" value="{{ $noticia->webmaster }}" />
                    </div>
                </div>

                <div class="writing-actions">
                    <button type="button" class="btn-secondary" id="btn_guardar_defaults">Guardar defaults</button>
                </div>
            </section>
        </div>

        <div class="publish-actions" aria-label="Acciones de publicación">
            <button type="button" id="btn_cancelar" class="btn-danger publish-cancel">Cancelar</button>
            <div class="publish-actions-right">
                @if ($modo === 'editar')
                    <button type="button" id="btn_eliminar" class="btn-danger">Eliminar noticia</button>
                @endif
                <button type="button" id="btn_vista_previa" class="btn-primary">Vista previa</button>
            </div>
        </div>
    </form>

    {{-- ===== Vista previa (el contenido lo filtra el servidor) ===== --}}
    <section id="vista_previa" class="preview-view" hidden aria-label="Vista previa de la noticia">
        <div class="article-wrapper preview-article">
            <h1 id="pv_titulo" class="article-title"></h1>
            <div id="pv_meta" class="article-meta"></div>
            <div id="pv_contenido" class="article-body"></div>
            <div id="pv_galeria" class="gallery-grid"></div>
            <p id="pv_aviso_carrusel" class="preview-carousel-note" hidden>Esta noticia no tiene imágenes. No aparecerá en el carrusel de la página del Tec.</p>
            <div class="credits-box">
                <div><strong>Edición</strong> <span id="pv_edicion"></span></div>
                <div><strong>Redacción</strong> <span id="pv_redaccion"></span></div>
                <div><strong>Fotografía</strong> <span id="pv_fotografia"></span></div>
                <div><strong>Webmaster</strong> <span id="pv_webmaster"></span></div>
            </div>
        </div>

        <div class="preview-actions">
            <button type="button" class="btn-secondary" id="btn_volver_editar">Volver a editar</button>
            <button type="button" class="btn-danger" id="btn_cancelar_previa">Cancelar</button>
            <button type="button" class="btn-success" id="btn_finalizar">Finalizar y publicar</button>
        </div>
    </section>
@endsection
