@extends('portal.layout')

@section('contenido')
    <section class="portal-hero">
        <div>
            <span class="eyebrow">Noticias institucionales</span>
            <h1 class="portal-title">Últimas Publicaciones</h1>
        </div>
        @auth
            <a href="{{ route('panel') }}" class="btn-secondary btn-sm">
                @include('partials.icono', ['n' => 'lista', 't' => 16])
                Ir al Panel Admin
            </a>
        @endauth
    </section>

    <section class="public-search-bar" role="search" aria-label="Buscar noticias">
        <div class="field field-search">
            <label for="buscar_texto">Buscar palabra clave:</label>
            <div class="input-icon">
                @include('partials.icono', ['n' => 'buscar', 't' => 18])
                <input type="text" id="buscar_texto" placeholder="Ej. Eventos, Ingeniería..." autocomplete="off" maxlength="100" />
            </div>
        </div>

        <div class="field">
            <label for="buscar_desde">Desde (Día exacto o inicio):</label>
            <input type="date" id="buscar_desde" />
        </div>

        <div class="field">
            <label for="buscar_hasta">Hasta (Opcional):</label>
            <input type="date" id="buscar_hasta" disabled />
        </div>

        <div class="search-actions">
            <button type="button" class="btn-primary" id="btn_buscar">
                @include('partials.icono', ['n' => 'buscar', 't' => 18])
                Buscar
            </button>
            <button type="button" class="btn-light" id="btn_limpiar">Limpiar</button>
        </div>
    </section>

    {{-- La primera tarjeta se muestra destacada (solo CSS) --}}
    <div class="news-grid" id="public_infinite_scroll" data-url="{{ route('portal.buscar') }}" aria-live="polite">
        @forelse ($noticias as $noticia)
            @include('portal.partials.tarjeta')
        @empty
            <div class="portal-mensaje">Aún no hay noticias publicadas.</div>
        @endforelse
    </div>
@endsection
