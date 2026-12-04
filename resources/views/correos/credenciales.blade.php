@extends('correos.plantilla')

@section('asunto', 'Su cuenta de HealthWare')

@section('contenido')
    <h1 style="margin:0 0 16px;font-size:22px;color:#1d1b20;">
        @if($motivo === \App\Services\CorreosService::CUENTA_NUEVA)
            Bienvenido a HealthWare
        @elseif($motivo === \App\Services\CorreosService::CUENTA_CORREO)
            Verifique su nuevo correo
        @else
            Sus datos de acceso
        @endif
    </h1>

    <p style="margin:0 0 12px;">Hola, {{ trim($usuario->nombres) }}.</p>

    @if($motivo === \App\Services\CorreosService::CUENTA_NUEVA)
        <p style="margin:0 0 12px;">Se creó su cuenta de HealthWare con el rol de <strong>{{ $usuario->rol?->rol ?? 'usuario' }}</strong>.</p>
    @elseif($motivo === \App\Services\CorreosService::CUENTA_CORREO)
        <p style="margin:0 0 12px;">El administrador cambió el correo de acceso de su cuenta a esta dirección. Para seguir usándola debe verificarla.</p>
    @elseif($motivo === \App\Services\CorreosService::CUENTA_RESTABLECIDA)
        <p style="margin:0 0 12px;">El administrador restableció su contraseña. Use la contraseña temporal de este mensaje para entrar.</p>
    @else
        <p style="margin:0 0 12px;">Se generaron nuevas credenciales para su cuenta. La contraseña anterior ya no sirve.</p>
    @endif

    @if($contrasenhaTemporal)
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:16px 0;background-color:#f4eff4;border-radius:12px;">
            <tr>
                <td style="padding:16px 20px;font-size:14px;line-height:1.7;">
                    <span style="color:#625b71;">Correo de acceso</span><br>
                    <strong>{{ $usuario->correo }}</strong><br>
                    <span style="color:#625b71;">Contraseña temporal (un solo uso)</span><br>
                    <strong style="font-family:Consolas,'Courier New',monospace;font-size:18px;letter-spacing:1px;">{{ $contrasenhaTemporal }}</strong>
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:0 0 8px;font-weight:bold;">Para empezar:</p>
    <ol style="margin:0 0 16px;padding-left:20px;">
        @if($enlaceVerificacion)
            <li style="margin-bottom:6px;">Verifique su cuenta con el botón de abajo (el enlace vence en {{ \App\Services\CorreosService::HORAS_VIGENCIA_ENLACE }} horas).</li>
        @endif
        @if($contrasenhaTemporal)
            <li style="margin-bottom:6px;">Inicie sesión con su correo y la contraseña temporal.</li>
            <li style="margin-bottom:6px;">El sistema le pedirá crear su propia contraseña. Elija una que solo usted conozca.</li>
        @else
            <li style="margin-bottom:6px;">Después de verificar, inicie sesión con su contraseña de siempre.</li>
        @endif
    </ol>

    @if($enlaceVerificacion)
        <p style="margin:20px 0;">
            <a href="{{ $enlaceVerificacion }}" style="display:inline-block;background-color:#6750a4;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:24px;font-weight:bold;">Verificar mi cuenta</a>
        </p>
        <p style="margin:0 0 16px;font-size:12px;color:#625b71;word-break:break-all;">Si el botón no funciona, copie este enlace en su navegador:<br>{{ $enlaceVerificacion }}</p>
    @else
        <p style="margin:20px 0;">
            <a href="{{ \App\Services\CorreosService::ruta('login') }}" style="display:inline-block;background-color:#6750a4;color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:24px;font-weight:bold;">Iniciar sesión</a>
        </p>
    @endif

    @if($contrasenhaTemporal)
        <p style="margin:0;font-size:13px;color:#625b71;">Por seguridad, no comparta esta contraseña con nadie y elimine este mensaje cuando termine de cambiarla.</p>
    @endif
    @if($contrasenhaTemporal)
        <p style="margin:16px 0 0;font-size:13px;color:#625b71;">Al entrar por primera vez deberá aceptar los <a href="{{ \App\Services\CorreosService::ruta('terminos') }}" style="color:#6750a4;">términos y condiciones de uso del sistema</a>. Léalos antes de iniciar sesión: incluyen la normativa, lo que no debe hacerse y las penalizaciones.</p>
    @endif

@endsection
