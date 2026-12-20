@php($urlEditar = Route::has('noticias.editar') ? route('noticias.editar', $noticia->id_noticia) : '#')
@php($titulo = filled($noticia->titulo) ? $noticia->titulo : '(Sin título)')
<li class="result-card news-row">
    <div class="news-row-main">
        <div class="news-row-meta">
            @if ((int) $noticia->habilitada === 1)
                <span class="badge badge-success">Publicada</span>
            @else
                <span class="badge badge-warning">Borrador</span>
            @endif
            <span class="meta-item card-date">
                @include('partials.icono', ['n' => 'calendario', 't' => 15])
                {{ $noticia->fechaCorta() ?: 'Sin fecha' }}
            </span>
            <span class="meta-item card-id">ID: {{ $noticia->id_noticia }}</span>
        </div>

        <a class="card-title" href="{{ $urlEditar }}">{{ $titulo }}</a>

        @if (filled($noticia->introduccion))
            <p class="card-intro">{{ $noticia->introduccion }}</p>
        @endif
    </div>

    <a class="btn-secondary btn-sm news-row-action" href="{{ $urlEditar }}" aria-label="Editar noticia: {{ $titulo }}">
        @include('partials.icono', ['n' => 'editar', 't' => 16])
        Editar
    </a>
</li>
