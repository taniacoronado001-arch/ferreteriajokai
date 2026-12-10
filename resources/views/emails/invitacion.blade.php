@extends('emails.plantilla')

@section('titulo', 'Tu cuenta de Ferretería Jokai')

@section('contenido')
    <h1 style="margin:0 0 12px;font-size:22px;">Tu cuenta está lista</h1>

    <p style="margin:0 0 14px;">
        Hola, {{ $usuario->nombre_usuario }}. Un administrador creó tu cuenta en el
        sistema de Ferretería Jokai con el rol <strong>{{ $rol }}</strong>@if ($sucursal) en la sucursal <strong>{{ $sucursal }}</strong>@endif.
    </p>

    <p style="margin:0 0 14px;">Tu usuario es: <strong>{{ $usuario->email }}</strong></p>

    <p style="margin:0 0 22px;">Para empezar, crea tu contraseña:</p>

    <p style="margin:0 0 22px;">
        <a href="{{ $url }}"
           style="display:inline-block;background:#f5b800;color:#121417;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:6px;">
            Crear mi contraseña
        </a>
    </p>

    <p style="margin:0 0 10px;color:#6b7280;font-size:13px;">
        El enlace es válido durante {{ $minutos }} minutos. Si caduca, pide a tu administrador
        que te envíe uno nuevo.
    </p>

    <p style="margin:0;color:#6b7280;font-size:12px;word-break:break-all;">
        Si el botón no funciona, copia esta dirección en tu navegador:<br>{{ $url }}
    </p>
@endsection