@extends('panel.layout')

@section('titulo', 'Acerca de')

@php($version = '2.0')

@section('contenido')
    <div class="result-card" style="text-align: center; padding: 50px; max-width: 800px; margin: 0 auto;">
        <h2 class="serif-title dark">Acerca del Sistema</h2>
        <p class="subtitle" style="margin-bottom: 30px;">Plataforma de gestión de contenidos informativos</p>

        <div class="about-content" style="color: var(--text-main); line-height: 1.8; font-size: 1.05rem;">
            <p>
                <strong>Tec Noticias</strong> es una plataforma diseñada para la administración, publicación y consulta de noticias
                e información institucional del <strong>Instituto Tecnológico de La Laguna</strong>.
            </p>

            <p>
                Esta versión fue desarrollada como una actualización integral del sistema anterior, incorporando mejoras en
                seguridad, rendimiento, organización del código y experiencia de usuario, con el objetivo de ofrecer una
                plataforma más moderna, estable y fácil de mantener.
            </p>

            <p>
                El sistema permite gestionar el contenido de manera eficiente, optimizando los procesos de publicación y
                facilitando el acceso a la información para la comunidad tecnológica.
            </p>

            <br>

            <p style="font-weight: bold; color: var(--primary);">
                Versión del Core: {{ $version }}
            </p>
        </div>
    </div>
@endsection
