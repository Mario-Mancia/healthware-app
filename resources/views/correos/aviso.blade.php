@extends('correos.plantilla')

@section('asunto', $asunto)
@section('color', $urgente ? '#b3261c' : '#6750a4')

@section('contenido')
    @if($urgente)
        <p style="margin:0 0 8px;font-size:12px;font-weight:bold;letter-spacing:1px;color:#b3261c;">AVISO URGENTE</p>
    @endif

    <h1 style="margin:0 0 16px;font-size:22px;color:#1d1b20;">{{ $titulo }}</h1>

    <p style="margin:0 0 12px;">Hola, {{ trim($nombre) }}.</p>

    @foreach($parrafos as $parrafo)
        <p style="margin:0 0 12px;">{{ $parrafo }}</p>
    @endforeach

    @if($enlace)
        <p style="margin:20px 0 0;">
            <a href="{{ $enlace }}" style="display:inline-block;background-color:{{ $urgente ? '#b3261c' : '#6750a4' }};color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:24px;font-weight:bold;">{{ $textoEnlace }}</a>
        </p>
    @endif
@endsection
