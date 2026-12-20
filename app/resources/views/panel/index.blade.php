@extends('panel.layout')

@section('titulo', 'Noticias')

@section('contenido')
    <header class="page-header">
        <div>
            <h1 class="page-title">Noticias</h1>
            <p class="page-subtitle">Busca, revisa y edita las noticias publicadas y los borradores.</p>
        </div>
    </header>

    <section class="filter-panel" aria-label="Filtros de búsqueda">
        <div class="field field-search">
            <label for="filtro_texto">Buscar palabra clave:</label>
            <div class="input-icon">
                @include('partials.icono', ['n' => 'buscar', 't' => 18])
                <input type="text" id="filtro_texto" placeholder="Ej. Egresados, Ingeniería..." autocomplete="off" maxlength="100" />
            </div>
        </div>

        <div class="field">
            <label for="filtro_desde">Desde:</label>
            <input type="date" id="filtro_desde" />
        </div>

        <div class="field">
            <label for="filtro_hasta">Hasta:</label>
            <input type="date" id="filtro_hasta" disabled />
        </div>

        <div class="field">
            <label for="filtro_estado">Mostrar:</label>
            <select id="filtro_estado">
                <option value="1">Publicadas</option>
                <option value="0">Borradores</option>
            </select>
        </div>

        <div class="filter-actions">
            <button type="button" class="btn-primary" id="btn_filtrar">
                @include('partials.icono', ['n' => 'buscar', 't' => 18])
                Buscar
            </button>
            <button type="button" class="btn-light" id="btn_limpiar_filtros">Limpiar</button>
        </div>
    </section>

    <section class="results-container" aria-labelledby="titulo-resultados">
        <div class="results-header">
            <h2 id="titulo-resultados">Últimas Noticias Registradas</h2>
            <span class="results-count">Mostrando resultados recientes</span>
        </div>

        {{-- id distinto a "infinite_scroll" para que no lo tome el admin.js viejo --}}
        <ul id="panel_lista" class="news-list" data-url="{{ route('panel.buscar') }}" aria-live="polite">
            @forelse ($noticias as $noticia)
                @include('panel.partials.fila')
            @empty
                <li class="empty-state">
                    @include('partials.icono', ['n' => 'vacio', 't' => 40])
                    <p class="empty-state-title">No hay noticias registradas en esta categoría.</p>
                    <a href="{{ route('noticias.crear') }}" class="btn-primary btn-sm">
                        @include('partials.icono', ['n' => 'plus', 't' => 16])
                        Nueva Noticia
                    </a>
                </li>
            @endforelse
        </ul>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/panel.js') }}"></script>
@endpush
