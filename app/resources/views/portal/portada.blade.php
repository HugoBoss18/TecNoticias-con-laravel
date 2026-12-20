@extends('portal.layout')

@section('contenido')
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 20px;">
        <h2 class="serif-title" style="font-size: 1.8rem; margin: 0;">Últimas Publicaciones</h2>
        @auth
            <a href="{{ route('panel') }}" class="btn-primary" style="text-decoration: none; font-size: 0.85rem; height: 36px; display: inline-flex; align-items: center;">Ir al Panel Admin</a>
        @endauth
    </div>

    <div class="public-search-bar">
        <div class="search-group" style="flex: 2; min-width: 200px;">
            <label for="buscar_texto">Buscar palabra clave:</label>
            <input type="text" id="buscar_texto" placeholder="Ej. Eventos, Ingeniería..." autocomplete="off" maxlength="100" />
        </div>

        <div class="search-group" style="flex: 1; min-width: 130px;">
            <label for="buscar_desde">Desde (Día exacto o inicio):</label>
            <input type="date" id="buscar_desde" />
        </div>

        <div class="search-group" style="flex: 1; min-width: 130px;">
            <label for="buscar_hasta">Hasta (Opcional):</label>
            <input type="date" id="buscar_hasta" disabled />
        </div>

        <div class="search-group" style="display: flex; flex-direction: row; gap: 10px; align-items: center;">
            <button type="button" class="btn-primary" id="btn_buscar" style="padding: 10px 20px;">Buscar</button>
            <button type="button" class="btn-light" id="btn_limpiar" style="padding: 10px 20px; border: 1px solid #d1d5db;">Limpiar</button>
        </div>
    </div>

    <div class="news-grid" id="public_infinite_scroll" data-url="{{ route('portal.buscar') }}">
        @forelse ($noticias as $noticia)
            @include('portal.partials.tarjeta')
        @empty
            <div class="portal-mensaje" style="grid-column: 1 / -1; text-align: center; padding: 20px; color: #6b7280;">Aún no hay noticias publicadas.</div>
        @endforelse
    </div>
@endsection
