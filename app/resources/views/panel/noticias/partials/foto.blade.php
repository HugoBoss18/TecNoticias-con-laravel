<div class="foto-card" data-id="{{ $foto->id_foto }}">
    <a href="{{ $foto->url() }}" data-fancybox="admin-gallery" data-caption="{{ $foto->pie }}">
        {{-- Las fotos viejas pueden no tener miniatura: se intenta el original y luego el placeholder --}}
        <img src="{{ $foto->urlMiniatura() }}"
             data-original="{{ $foto->url() }}"
             data-placeholder="{{ asset('assets/img/placeholder.webp') }}"
             onerror="if (!this.dataset.fallo) { this.dataset.fallo = 1; this.src = this.dataset.original; } else { this.onerror = null; this.src = this.dataset.placeholder; }"
             alt="" />
    </a>
    <input type="text" class="foto-pie" maxlength="255" value="{{ $foto->pie }}" placeholder="Pie de foto (Opcional)..." />
    <div class="foto-actions">
        <button type="button" class="btn-foto-save">Guardar</button>
        <button type="button" class="btn-foto-delete">Borrar</button>
    </div>
    <span class="foto-estatus" style="font-size: 0.85rem; display: block; margin-top: 8px;"></span>
</div>
