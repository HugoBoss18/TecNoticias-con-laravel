@php($placeholder = asset('assets/img/placeholder.webp'))
<a href="{{ route('portal', ['idn' => $noticia->id_noticia]) }}" class="news-card">
    <img src="{{ $noticia->portada ? $noticia->portada->url() : $placeholder }}"
         class="news-card-img" loading="lazy" alt="Portada"
         onerror="this.onerror=null; this.src='{{ $placeholder }}';" />
    <div class="news-card-content">
        <span class="news-card-date">{{ $noticia->fechaCorta() }}</span>
        <h3 class="news-card-title">{{ $noticia->titulo }}</h3>
        <p class="news-card-intro">{{ $noticia->introduccion }}</p>
    </div>
</a>
