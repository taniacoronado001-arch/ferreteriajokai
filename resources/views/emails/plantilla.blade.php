<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Ferretería Jokai')</title>
</head>
<body style="margin:0;padding:0;background:#f1f2f4;font-family:Arial,Helvetica,sans-serif;color:#1b1e23;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f2f4;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:10px;overflow:hidden;">
                    {{-- Encabezado: texto sobre fondo negro (las imágenes remotas suelen bloquearse en el correo) --}}
                    <tr>
                        <td style="background:#121417;padding:22px 28px;border-bottom:5px solid #f5b800;">
                            <span style="font-size:13px;letter-spacing:3px;color:#d9dce2;">FERRETERÍA</span><br>
                            <span style="font-size:30px;font-weight:bold;letter-spacing:2px;color:#ffffff;">JOK<span style="color:#f5b800;">AI</span></span>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px;font-size:15px;line-height:1.6;">
                            @yield('contenido')
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:16px 28px;background:#f7f7f8;font-size:12px;color:#6b7280;">
                            Este mensaje se envió automáticamente desde el sitio web de Ferretería Jokai.
                            Si no esperabas este correo, puedes ignorarlo.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>