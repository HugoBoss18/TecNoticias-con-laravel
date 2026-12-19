@extends('panel.layout')

@section('titulo', $modo === 'editar' ? 'Editar Noticia' : 'Publicar Noticia')

@push('scripts_previos')
    <script src="{{ asset('assets/vendor/tinymce/tinymce.min.js') }}"></script>
@endpush

@push('estilos')
    <link rel="stylesheet" href="{{ asset('assets/vendor/fancybox/fancybox.css') }}" />
@endpush

@push('scripts')
    <script src="{{ asset('assets/vendor/fancybox/fancybox.umd.js') }}"></script>
    <script src="{{ asset('assets/js/publicador.js') }}"></script>
    <script src="{{ asset('assets/js/imagenes.js') }}"></script>
@endpush

@php($textoCancelar = $modo === 'editar' ? 'Eliminar Definitivamente' : 'Cancelar Publicación')

@section('contenido')
    {{-- IDs distintos a los del publicar.php viejo para que admin.js no intervenga --}}
    <div class="result-card" style="padding: 40px;" id="publicador"
         data-id="{{ $noticia->id_noticia ?? 0 }}"
         data-modo="{{ $modo }}"
         data-url-base="{{ url('noticias') }}"
         data-url-panel="{{ route('panel') }}"
         data-url-fotos="{{ url('fotos') }}"
         data-url-defaults="{{ route('preferencias.creditos') }}"
         data-def-edicion="{{ $usuario->editor }}"
         data-def-redaccion="{{ $usuario->redactor }}"
         data-def-fotografia="{{ $usuario->fotografo }}"
         data-def-webmaster="{{ $usuario->webmaster }}">

        <h2 class="serif-title dark">{{ $modo === 'editar' ? 'Editar Noticia' : 'Redactar Nueva Noticia' }}</h2>
        <p class="subtitle" style="margin-bottom: 30px;">Completa los siguientes pasos para guardar la información.</p>

        <div id="pasos" style="display: flex; justify-content: space-between; margin-bottom: 30px; border-bottom: 2px solid var(--border-light); padding-bottom: 15px; font-weight: 600;">
            <div class="paso step-dark-left" data-paso="1">1. Contenido</div>
            <div class="paso step-light-left" data-paso="2">2. Imágenes</div>
            <div class="paso step-light-left" data-paso="3">3. Datos Redacción</div>
            <div class="paso step-light-left" data-paso="4">4. Vista Previa</div>
        </div>

        {{-- ========== PASO 1: CONTENIDO ========== --}}
        <div id="paso1" class="paso-contenido">
            <div style="display: flex; gap: 20px; margin-bottom: 20px; flex-wrap: wrap;">
                <div class="search-group" style="flex: 3; min-width: 250px;">
                    <label for="titulo">Título de la noticia:</label>
                    <input type="text" id="titulo" maxlength="100" style="width: 100%;" value="{{ $noticia->titulo }}" />
                </div>
                <div class="search-group" style="flex: 1; min-width: 150px;">
                    <label for="fecha">Fecha:</label>
                    <input type="date" id="fecha" style="width: 100%;" value="{{ $noticia->fecha !== '0000-00-00' ? $noticia->fecha : '' }}" />
                </div>
            </div>

            <div class="search-group" style="margin-bottom: 20px;">
                <label for="introduccion">Introducción (Resumen breve para la tarjeta principal):</label>
                <textarea id="introduccion" rows="3" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 6px; font-family: inherit; background: var(--bg-input); color: var(--text-main);">{{ $noticia->introduccion }}</textarea>
            </div>

            <div class="search-group" style="margin-bottom: 20px;">
                <label for="contenido">Contenido Completo:</label>
                <textarea id="contenido" rows="15" style="width: 100%;">{{ $contenido }}</textarea>
            </div>

            <div style="margin-bottom: 20px; padding: 15px; background: var(--bg-input); border: 1px solid var(--border-light); border-radius: 8px;">
                <input type="checkbox" id="destacada" value="1" {{ (int) $noticia->destacada === 1 ? 'checked' : '' }}>
                <label for="destacada" style="font-weight: 600; margin-left: 5px; color: var(--text-main);">Marcar como Noticia Principal (Slider del Inicio)</label>
            </div>

            <div style="display: flex; justify-content: space-between; flex-direction: row-reverse; margin-top: 40px;">
                <button type="button" class="btn-primary" id="btn_paso1">Siguiente Paso ➔</button>
                <button type="button" class="btn-secondary btn-cancelar" style="background: var(--danger); color: white; border: none;">{{ $textoCancelar }}</button>
            </div>
        </div>

        {{-- ========== PASO 2: IMÁGENES ========== --}}
        <div id="paso2" class="paso-contenido" style="display: none;">
            <div id="zona_subida" class="upload-zone">
                <input type="file" id="archivos" multiple accept="image/jpeg,image/png,image/gif" hidden>
                <div class="upload-content">
                    <h3>Seleccionar Imágenes</h3>
                    <p>Arrastra y suelta tus imágenes aquí</p>
                    <span>Archivos permitidos: JPG / PNG / GIF (máx. 10 MB cada una)</span>
                    <br>
                    <button type="button" class="btn-primary upload-select-btn" id="btn_elegir">Elegir imágenes</button>
                </div>
            </div>

            <div id="preview-container"></div>

            <button type="button" class="btn-primary upload-server-btn" id="btn_subir">Subir al Servidor</button>

            <div style="text-align: center; margin-top: 15px;">
                <span id="estatus_subida" style="color: var(--primary); font-weight: 600;"></span>
                <img id="cargando" src="{{ asset('assets/img/loadi.gif') }}" style="display: none; width: 30px; vertical-align: middle;" alt="" />
            </div>

            <div id="fotos_album" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 15px; margin-top: 30px;">
                @if ($noticia->exists)
                    @include('panel.noticias.partials.fotos', ['fotos' => $noticia->fotos])
                @endif
            </div>

            <div style="display: flex; justify-content: space-between; flex-direction: row-reverse; margin-top: 40px;">
                <button type="button" class="btn-primary" id="btn_paso2">Siguiente Paso ➔</button>
                <button type="button" class="btn-secondary btn-cancelar" style="background: var(--danger); color: white; border: none;">{{ $textoCancelar }}</button>
            </div>
        </div>

        {{-- ========== PASO 3: DATOS DE REDACCIÓN ========== --}}
        <div id="paso3" class="paso-contenido" style="display: none;">
            <div style="margin-bottom: 25px; background: var(--bg-input); border: 1px solid var(--border-light); padding: 15px; border-radius: 8px;">
                <input type="checkbox" id="usar_defaults" />
                <label for="usar_defaults" style="font-weight: 600; color: var(--primary);">Autocompletar con mis datos predeterminados</label>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="search-group">
                    <label for="edicion">Edición:</label>
                    <input type="text" id="edicion" maxlength="60" style="width: 100%;" value="{{ $noticia->edicion }}" />
                </div>
                <div class="search-group">
                    <label for="redaccion">Redacción:</label>
                    <input type="text" id="redaccion" maxlength="60" style="width: 100%;" value="{{ $noticia->redaccion }}" />
                </div>
                <div class="search-group">
                    <label for="fotografia">Fotografía:</label>
                    <input type="text" id="fotografia" maxlength="60" style="width: 100%;" value="{{ $noticia->fotografia }}" />
                </div>
                <div class="search-group">
                    <label for="webmaster">Webmaster:</label>
                    <input type="text" id="webmaster" maxlength="60" style="width: 100%;" value="{{ $noticia->webmaster }}" />
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; flex-direction: row-reverse; margin-top: 40px; gap: 15px; flex-wrap: wrap;">
                <div style="display: flex; gap: 15px; flex-direction: row-reverse;">
                    <button type="button" class="btn-primary" id="btn_paso3">Generar Vista Previa ➔</button>
                    <button type="button" class="btn-secondary" id="btn_guardar_defaults">Guardar Defaults</button>
                </div>
                <button type="button" class="btn-secondary btn-cancelar" style="background: var(--danger); color: white; border: none;">{{ $textoCancelar }}</button>
            </div>
        </div>

        {{-- ========== PASO 4: VISTA PREVIA ========== --}}
        <div id="paso4" class="paso-contenido" style="display: none;">
            <div id="vista_previa"></div>

            <div style="display: flex; justify-content: space-between; flex-direction: row-reverse; margin-top: 40px;">
                <button type="button" class="btn-primary" id="btn_publicar" style="background: var(--success); border: none; font-size: 1.1rem; padding: 10px 25px;">Finalizar y Publicar</button>
                <button type="button" class="btn-secondary btn-cancelar" style="background: var(--danger); color: white; border: none;">{{ $textoCancelar }}</button>
            </div>
        </div>
    </div>
@endsection
