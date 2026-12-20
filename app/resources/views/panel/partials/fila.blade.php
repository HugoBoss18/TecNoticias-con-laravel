<li class="result-card">
    {{-- flex-wrap: en celular los datos bajan debajo del título en lugar de aplastarlo --}}
    <div class="card-header" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 8px 15px;">
        {{-- El enlace a editar se activa cuando exista el publicador --}}
        <a class="card-title"
           href="{{ Route::has('noticias.editar') ? route('noticias.editar', $noticia->id_noticia) : '#' }}"
           style="flex: 1 1 220px; min-width: 0; overflow-wrap: anywhere; margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.4;">
            {{ filled($noticia->titulo) ? $noticia->titulo : '(Sin título)' }}
        </a>

        <div class="card-meta" style="flex-shrink: 0; display: flex; align-items: center; white-space: nowrap;">
            @if ((int) $noticia->habilitada === 1)
                <span style="background:#d1fae5; color:#065f46; padding:2px 8px; border-radius:4px; font-weight:600; font-size:0.8rem; margin-right:10px;">Publicada</span>
            @else
                <span style="background:#fef3c7; color:#92400e; padding:2px 8px; border-radius:4px; font-weight:600; font-size:0.8rem; margin-right:10px;">Borrador</span>
            @endif
            <span class="card-date">{{ $noticia->fechaCorta() ?: 'Sin fecha' }}</span>
            <span class="card-id" style="margin-left: 10px;">ID: {{ $noticia->id_noticia }}</span>
        </div>
    </div>

    <p class="card-intro">{{ $noticia->introduccion }}</p>
</li>
