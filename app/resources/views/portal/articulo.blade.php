@extends('portal.layout')

@section('titulo', $noticia->titulo)

@section('contenido')
    @php($placeholder = asset('assets/img/placeholder.webp'))

    <div class="article-wrapper">
        <a href="{{ route('portal') }}" style="display:inline-block; margin-bottom:20px; color:var(--text-muted); text-decoration:none; font-weight:600;">← Volver a la portada</a>

        <h1 class="article-title">{{ $noticia->titulo }}</h1>

        <div class="article-meta">
            <span>Publicado el {{ $noticia->fechaLarga() }}</span>
            @auth
                <a href="{{ route('noticias.editar', $noticia->id_noticia) }}"
                   style="color: var(--primary); font-weight: bold; text-decoration: none; font-size: 1rem;">Editar Noticia</a>
            @endauth
        </div>

        {{-- Contenido ya filtrado por LimpiadorHtml --}}
        <div class="article-body">
            {!! $contenido !!}
        </div>

        @if ($noticia->fotos->isNotEmpty())
            <h3 class="serif-title" style="margin-top: 50px; font-size: 1.5rem; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px;">Galería de Imágenes</h3>
            <div class="gallery-grid">
                @foreach ($noticia->fotos as $foto)
                    <div class="gallery-item">
                        <a href="{{ $foto->url() }}" data-fancybox="gallery" data-caption="{{ $foto->pie }}">
                            <img src="{{ $foto->url() }}" loading="lazy" alt="{{ $foto->pie }}" title="{{ $foto->pie }}"
                                 onerror="this.onerror=null; this.src='{{ $placeholder }}';" />
                        </a>
                        @if (filled($foto->pie))
                            <p style="font-size: 0.8rem; color: #64748b; margin-top: 5px; text-align: center;">{{ $foto->pie }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="credits-box">
            <div><strong>Edición</strong> {{ $noticia->edicion ?: 'N/A' }}</div>
            <div><strong>Redacción</strong> {{ $noticia->redaccion ?: 'N/A' }}</div>
            <div><strong>Fotografía</strong> {{ $noticia->fotografia ?: 'N/A' }}</div>
            <div><strong>Webmaster</strong> {{ $noticia->webmaster ?: 'N/A' }}</div>
        </div>

        <div style="display: flex; justify-content: space-between; margin-top: 50px; border-top: 1px solid #e2e8f0; padding-top: 30px;">
            <div style="flex: 1; padding-right: 20px;">
                @if ($anterior)
                    <a href="{{ route('portal', ['idn' => $anterior->id_noticia]) }}" style="text-decoration: none; display: block;">
                        <span style="color: var(--primary); font-weight: 600; font-size: 0.9rem; text-transform: uppercase;">&larr; Noticia Anterior</span><br>
                        <span style="font-family: 'Playfair Display', serif; font-size: 1.1rem; color: var(--text-main); font-weight: 600;">{{ $anterior->titulo }}</span>
                    </a>
                @endif
            </div>
            <div style="flex: 1; text-align: right; padding-left: 20px;">
                @if ($siguiente)
                    <a href="{{ route('portal', ['idn' => $siguiente->id_noticia]) }}" style="text-decoration: none; display: block;">
                        <span style="color: var(--primary); font-weight: 600; font-size: 0.9rem; text-transform: uppercase;">Siguiente Noticia &rarr;</span><br>
                        <span style="font-family: 'Playfair Display', serif; font-size: 1.1rem; color: var(--text-main); font-weight: 600;">{{ $siguiente->titulo }}</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
@endsection
