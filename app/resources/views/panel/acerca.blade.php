@extends('panel.layout')

@section('titulo', 'Acerca de')

@section('contenido')
    <div class="page-narrow">
        <article class="card about-card">
            <header class="about-hero">
                <img src="{{ asset('assets/img/teclogo180.webp') }}" alt="Logo del Instituto Tecnológico de La Laguna" class="about-logo" width="72" height="72">
                <h1 class="page-title">Acerca del Sistema</h1>
                <p class="page-subtitle">Plataforma de gestión de contenidos informativos</p>
            </header>

            <div class="about-content">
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
                        <li>@include('partials.icono', ['n' => 'check', 't' => 18]) Redactar noticias con editor de texto enriquecido</li>
                        <li>@include('partials.icono', ['n' => 'check', 't' => 18]) Subir imágenes y agregar pies de foto</li>
                        <li>@include('partials.icono', ['n' => 'check', 't' => 18]) Marcar una noticia como principal en el slider del inicio</li>
                        <li>@include('partials.icono', ['n' => 'check', 't' => 18]) Registrar los datos de redacción de cada nota</li>
                        <li>@include('partials.icono', ['n' => 'check', 't' => 18]) Revisar una vista previa antes de publicar</li>
                        <li>@include('partials.icono', ['n' => 'check', 't' => 18]) Usar el sistema en computadora, tablet o celular</li>
                    </ul>
                </section>

                <div class="about-credits">
                    <p>Hecha por <strong>Hugo Montaña</strong> y <strong>José González</strong> &middot; {{ date('Y') }}</p>
                    <p>Instituto Tecnol&oacute;gico de La Laguna</p>
                </div>
            </div>
        </article>
    </div>
@endsection
