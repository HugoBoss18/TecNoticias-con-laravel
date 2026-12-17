@extends('panel.layout')

@section('contenido')
    <div class="result-card" style="padding: 40px; text-align: center;">
        <h2 class="serif-title dark">Bienvenido, {{ auth()->user()->name }}</h2>
        <p class="subtitle">Aquí irá el listado de noticias (siguiente paso).</p>
    </div>
@endsection
