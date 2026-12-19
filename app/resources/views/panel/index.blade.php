@extends('panel.layout')

@section('contenido')
    <div class="search-panel-inline">
        <div class="search-group search-text-group">
            <label for="filtro_texto">Buscar palabra clave:</label>
            <input type="text" id="filtro_texto" placeholder="Ej. Egresados, Ingeniería..." autocomplete="off" maxlength="100" />
        </div>

        <div class="search-group search-date-group">
            <label for="filtro_desde">Desde:</label>
            <input type="date" id="filtro_desde" />
        </div>

        <div class="search-group search-date-group">
            <label for="filtro_hasta">Hasta:</label>
            <input type="date" id="filtro_hasta" disabled />
        </div>

        <div class="search-group search-status-group">
            <label for="filtro_estado">Mostrar:</label>
            <select id="filtro_estado">
                <option value="1">Publicadas</option>
                <option value="0">Borradores</option>
            </select>
        </div>

        <div class="search-group search-btn-group">
            <button type="button" class="btn-primary" id="btn_filtrar">Buscar</button>
            <button type="button" class="btn-light" id="btn_limpiar_filtros">Limpiar</button>
        </div>
    </div>

    <div class="results-container">
        <div class="results-header">
            <h3>Últimas Noticias Registradas</h3>
            <span class="results-count">Mostrando resultados recientes</span>
        </div>

        {{-- id distinto a "infinite_scroll" para que no lo tome el admin.js viejo --}}
        <ul id="panel_lista" class="news-list" data-url="{{ route('panel.buscar') }}">
            @forelse ($noticias as $noticia)
                @include('panel.partials.fila')
            @empty
                <li><p class="empty-state">No hay noticias registradas en esta categoría.</p></li>
            @endforelse
        </ul>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/panel.js') }}"></script>
@endpush
