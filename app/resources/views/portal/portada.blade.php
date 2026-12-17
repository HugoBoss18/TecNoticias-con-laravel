@extends('portal.layout')

@section('contenido')
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 class="serif-title" style="font-size: 1.8rem; margin: 0;">Últimas Publicaciones</h2>
    </div>

    {{-- La barra de búsqueda y el scroll infinito se agregan en el siguiente paso --}}

    @if ($noticias->isNotEmpty())
        <div class="news-grid" id="public_infinite_scroll">
            @foreach ($noticias as $noticia)
                @include('portal.partials.tarjeta')
            @endforeach
        </div>
    @else
        <p style="text-align: center; color: var(--text-muted); margin-top: 50px;">Aún no hay noticias publicadas.</p>
    @endif
@endsection
