@extends('layouts.app_layout')

@section('titulo', 'Panel de inicio')

@section('contenido')

    <div class="hw-page">

        <header class="hw-header">
            <div class="hw-heading">
                <div class="hw-heading-icon">
                    <span class="material-symbols-outlined">dashboard</span>
                </div>
                <div>
                    <h1 class="hw-title">Bienvenido{{ !empty($nombreUsuario) ? ', ' . $nombreUsuario : '' }}</h1>
                    <p class="hw-subtitle">Use el menú lateral para acceder a sus módulos.</p>
                </div>
            </div>
        </header>

        <section class="hw-surface">
            <div class="hw-empty">
                <span class="material-symbols-outlined">monitoring</span>
                <h3>Su panel está en preparación</h3>
                <p>Mientras tanto, todos sus módulos están disponibles desde el menú.</p>
            </div>
        </section>

    </div>

@endsection
