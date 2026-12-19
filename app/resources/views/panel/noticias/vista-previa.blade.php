<div style="background: var(--bg-input); padding: 40px; border: 1px solid var(--border-light); border-radius: 8px;">
    <h1 style="font-family: 'Playfair Display', serif; color: var(--primary); margin-top: 0;">{{ $noticia->titulo }}</h1>
    <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 30px;">{{ $noticia->fechaLarga() }}</p>

    @if (filled($noticia->introduccion))
        <p style="font-style: italic; color: var(--text-muted); margin-bottom: 25px;">{{ $noticia->introduccion }}</p>
    @endif

    {{-- Contenido ya filtrado por LimpiadorHtml --}}
    <div style="line-height: 1.7; color: var(--text-main); font-size: 1.05rem;">{!! $contenido !!}</div>

    {{-- Galería: igual que en el portal --}}
    @if ($noticia->fotos->isNotEmpty())
        <h3 class="serif-title" style="margin-top: 40px; font-size: 1.4rem; border-bottom: 2px solid var(--border-light); padding-bottom: 10px;">
            Galería de Imágenes ({{ $noticia->fotos->count() }})
        </h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px; margin-top: 20px;">
            @foreach ($noticia->fotos as $foto)
                <div>
                    <a href="{{ $foto->url() }}" data-fancybox="vista-previa" data-caption="{{ $foto->pie }}">
                        <img src="{{ $foto->url() }}" alt="{{ $foto->pie }}" loading="lazy"
                             style="width: 100%; height: 140px; object-fit: cover; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"
                             onerror="this.onerror=null; this.src='{{ asset('assets/img/placeholder.webp') }}';" />
                    </a>
                    @if (filled($foto->pie))
                        <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 5px; text-align: center;">{{ $foto->pie }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <p style="margin-top: 40px; color: var(--text-muted); font-style: italic;">Esta noticia no tiene imágenes. No aparecerá en el carrusel de la página del Tec.</p>
    @endif

    <hr style="margin: 40px 0; border: none; border-top: 1px solid var(--border-light);" />

    <div style="font-size: 0.9rem; color: var(--text-muted); display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
        <p><strong style="color: var(--text-main);">Edición:</strong> {{ $noticia->edicion }}</p>
        <p><strong style="color: var(--text-main);">Redacción:</strong> {{ $noticia->redaccion }}</p>
        <p><strong style="color: var(--text-main);">Fotografía:</strong> {{ $noticia->fotografia }}</p>
        <p><strong style="color: var(--text-main);">Webmaster:</strong> {{ $noticia->webmaster }}</p>
    </div>
</div>
