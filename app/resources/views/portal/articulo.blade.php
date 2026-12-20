@extends('portal.layout')

@section('titulo', $noticia->titulo)

@section('contenido')
    @php($placeholder = asset('assets/img/placeholder.webp'))

    <div class="article-shell">
    <a href="{{ route('portal') }}" class="back-link">
        @include('partials.icono', ['n' => 'izquierda', 't' => 18])
        Volver a la portada
    </a>

    <article class="article-wrapper article-page">
        <header class="article-header">
            <span class="eyebrow">Tec Noticias</span>
            <h1 class="article-title">{{ $noticia->titulo }}</h1>

            <div class="article-meta">
                <span class="meta-item">
                    @include('partials.icono', ['n' => 'calendario', 't' => 16])
                    Publicado el {{ $noticia->fechaLarga() }}
                </span>
                @auth
                    <a href="{{ route('noticias.editar', $noticia->id_noticia) }}" class="btn-secondary btn-sm article-edit">
                        @include('partials.icono', ['n' => 'editar', 't' => 16])
                        Editar Noticia
                    </a>
                @endauth
            </div>
        </header>

        {{-- Contenido ya filtrado por LimpiadorHtml --}}
        <div class="article-body">
            {!! $contenido !!}
        </div>

        @if ($noticia->fotos->isNotEmpty())
            <section aria-labelledby="titulo-galeria">
                <h2 id="titulo-galeria" class="section-heading">Galería de Imágenes</h2>
                <div class="gallery-grid">
                    @foreach ($noticia->fotos as $foto)
                        <figure class="gallery-item">
                            <a href="{{ $foto->url() }}" data-fancybox="gallery" data-caption="{{ $foto->pie }}">
                                <img src="{{ $foto->url() }}" loading="lazy"
                                     alt="{{ filled($foto->pie) ? $foto->pie : 'Imagen de la galería de la noticia' }}"
                                     onerror="this.onerror=null; this.src='{{ $placeholder }}';" />
                            </a>
                            @if (filled($foto->pie))
                                <figcaption>{{ $foto->pie }}</figcaption>
                            @endif
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="credits-box" aria-label="Créditos de la noticia">
            <div><strong>Edición</strong> {{ $noticia->edicion ?: 'N/A' }}</div>
            <div><strong>Redacción</strong> {{ $noticia->redaccion ?: 'N/A' }}</div>
            <div><strong>Fotografía</strong> {{ $noticia->fotografia ?: 'N/A' }}</div>
            <div><strong>Webmaster</strong> {{ $noticia->webmaster ?: 'N/A' }}</div>
        </section>
    </article>

    @if ($anterior || $siguiente)
        <nav class="article-nav" aria-label="Más noticias">
            <div class="article-nav-prev">
                @if ($anterior)
                    <a href="{{ route('portal', ['idn' => $anterior->id_noticia]) }}" class="article-nav-link">
                        <span class="article-nav-label">
                            @include('partials.icono', ['n' => 'izquierda', 't' => 16])
                            Noticia Anterior
                        </span>
                        <span class="article-nav-title">{{ $anterior->titulo }}</span>
                    </a>
                @endif
            </div>
            <div class="article-nav-next">
                @if ($siguiente)
                    <a href="{{ route('portal', ['idn' => $siguiente->id_noticia]) }}" class="article-nav-link">
                        <span class="article-nav-label">
                            Siguiente Noticia
                            @include('partials.icono', ['n' => 'derecha', 't' => 16])
                        </span>
                        <span class="article-nav-title">{{ $siguiente->titulo }}</span>
                    </a>
                @endif
            </div>
        </nav>
    @endif
    </div>
@endsection
