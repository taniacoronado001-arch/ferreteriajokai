@extends('emails.plantilla')

@section('titulo', 'Restablece tu contraseña')

@section('contenido')
    <h1 style="margin:0 0 12px;font-size:22px;">Restablece tu contraseña</h1>

    <p style="margin:0 0 14px;">
        Hola, {{ $usuario->nombre_usuario }}. Recibimos una solicitud para crear una
        nueva contraseña en tu cuenta de Ferretería Jokai.
    </p>

    <p style="margin:0 0 22px;">
        <a href="{{ $url }}"
           style="display:inline-block;background:#f5b800;color:#121417;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:6px;">
            Crear nueva contraseña
        </a>
    </p>

    <p style="margin:0 0 10px;color:#6b7280;font-size:13px;">
        El enlace es válido durante {{ $minutos }} minutos. Si no fuiste tú, no hagas nada:
        tu contraseña actual sigue funcionando.
    </p>

    <p style="margin:0;color:#6b7280;font-size:12px;word-break:break-all;">
        Si el botón no funciona, copia esta dirección en tu navegador:<br>{{ $url }}
    </p>
@endsection