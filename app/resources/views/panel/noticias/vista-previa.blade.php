<div style="background: var(--bg-input); padding: 40px; border: 1px solid var(--border-light); border-radius: 8px;">
    <h1 style="font-family: 'Playfair Display', serif; color: var(--primary); margin-top: 0;">{{ $noticia->titulo }}</h1>
    <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 30px;">{{ $noticia->fechaLarga() }}</p>

    @if (filled($noticia->introduccion))
        <p style="font-style: italic; color: var(--text-muted); margin-bottom: 25px;">{{ $noticia->introduccion }}</p>
    @endif

    {{-- Contenido ya filtrado por LimpiadorHtml --}}
    <div style="line-height: 1.7; color: var(--text-main); font-size: 1.05rem;">{!! $contenido !!}</div>

    <hr style="margin: 40px 0; border: none; border-top: 1px solid var(--border-light);" />

    <div style="font-size: 0.9rem; color: var(--text-muted); display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
        <p><strong style="color: var(--text-main);">Edición:</strong> {{ $noticia->edicion }}</p>
        <p><strong style="color: var(--text-main);">Redacción:</strong> {{ $noticia->redaccion }}</p>
        <p><strong style="color: var(--text-main);">Fotografía:</strong> {{ $noticia->fotografia }}</p>
        <p><strong style="color: var(--text-main);">Webmaster:</strong> {{ $noticia->webmaster }}</p>
    </div>
</div>
