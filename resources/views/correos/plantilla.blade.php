<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('asunto', 'HealthWare')</title>
</head>
<body style="margin:0;padding:0;background-color:#f4eff4;font-family:Arial,Helvetica,sans-serif;color:#1d1b20;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4eff4;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background-color:@yield('color', '#6750a4');padding:20px 28px;color:#ffffff;font-size:20px;font-weight:bold;">
                            HealthWare
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;font-size:15px;line-height:1.55;color:#1d1b20;">
                            @yield('contenido')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px 24px;font-size:12px;line-height:1.5;color:#625b71;border-top:1px solid #e7e0ec;">
                            Este es un mensaje automático de HealthWare. Por favor no responda a este correo.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
