@extends('panel.layout')

@section('titulo', 'Acerca de')

@push('estilos')
    <style>
        .about-wrapper { max-width: 800px; margin: 0 auto; }
        .about-card { padding: 50px; }
        .about-section { margin-top: 2.5rem; text-align: left; }
        .about-section h3 { color: var(--primary); margin-bottom: .75rem; font-size: 1.15rem; }
        .about-list { list-style: none; padding: 0; margin: 0; display: grid; gap: .6rem;
                      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
        .about-list li { padding: .75rem 1rem; border: 1px solid #e5e7eb; border-radius: 8px; font-size: .95rem; }

        .about-credits { margin-top: 2.5rem; padding-top: 1.5rem; border-top: 1px solid #e5e7eb;
                         font-size: .95rem; text-align: center; }

        /* Celular: menos relleno para que el texto tenga espacio */
        @media (max-width: 640px) {
            .about-card { padding: 28px 18px; }
            .about-list { grid-template-columns: 1fr; }
        }
    </style>
@endpush

@section('contenido')
    <div class="about-wrapper">
        <div class="result-card about-card">
            <div style="text-align: center;">
                <h2 class="serif-title dark">Acerca del Sistema</h2>
                <p class="subtitle" style="margin-bottom: 30px;">Plataforma de gestión de contenidos informativos</p>
            </div>

            <div class="about-content" style="color: var(--text-main); line-height: 1.8; font-size: 1.05rem;">
                <p>
                    <strong>Tec Noticias</strong> es la plataforma del <strong>Instituto Tecnológico de La Laguna</strong>
                    para redactar, administrar y publicar noticias e información institucional, y ponerla al alcance
                    de toda la comunidad tecnológica.
                </p>

                <p>
                    Esta versión es una actualización integral del sistema anterior, con mejoras en seguridad,
                    rendimiento, organización del código y experiencia de usuario, pensada para ser más moderna,
                    estable y fácil de mantener.
                </p>

                <section class="about-section">
                    <h3>¿Qué puedes hacer?</h3>
                    <ul class="about-list">
                        <li>Redactar noticias con editor de texto enriquecido</li>
                        <li>Subir imágenes y agregar pies de foto</li>
                        <li>Marcar una noticia como principal en el slider del inicio</li>
                        <li>Registrar los datos de redacción de cada nota</li>
                        <li>Revisar una vista previa antes de publicar</li>
                        <li>Usar el sistema en computadora, tablet o celular</li>
                    </ul>
                </section>

                <div class="about-credits">
                    <p>Hecha por <strong>Hugo Montaña</strong> y <strong>José González</strong> &middot; {{ date('Y') }}</p>
                    <p style="font-size: .85rem; color: var(--text-muted, #6b7280);">
                        Instituto Tecnol&oacute;gico de La Laguna
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
