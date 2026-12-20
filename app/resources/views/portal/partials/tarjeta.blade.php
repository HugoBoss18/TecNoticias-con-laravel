@php($placeholder = asset('assets/img/placeholder.webp'))
<a href="{{ route('portal', ['idn' => $noticia->id_noticia]) }}" class="news-card">
    <span class="news-card-media">
        {{-- alt vacío: el título de la tarjeta ya describe el enlace --}}
        <img src="{{ $noticia->portada ? $noticia->portada->url() : $placeholder }}"
             class="news-card-img" loading="lazy" alt=""
             onerror="this.onerror=null; this.src='{{ $placeholder }}';" />
    </span>
    <span class="news-card-content">
        <span class="news-card-date">
            @include('partials.icono', ['n' => 'calendario', 't' => 14])
            {{ $noticia->fechaCorta() }}
        </span>
        <h2 class="news-card-title">{{ $noticia->titulo }}</h2>
        @if (filled($noticia->introduccion))
            <span class="news-card-intro">{{ $noticia->introduccion }}</span>
        @endif
        <span class="news-card-more">
            Leer nota
            @include('partials.icono', ['n' => 'derecha', 't' => 16])
        </span>
    </span>
</a>
