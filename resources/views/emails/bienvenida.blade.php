@extends('emails.plantilla')

@section('titulo', 'Bienvenido a Ferretería Jokai')

@section('contenido')
    <h1 style="margin:0 0 12px;font-size:22px;">¡Hola, {{ $usuario->nombre_usuario }}!</h1>

    <p style="margin:0 0 14px;">
        Tu cuenta en Ferretería Jokai quedó creada. Desde ahora puedes consultar
        productos y precios, y solicitar cotizaciones en línea.
    </p>

    <p style="margin:0 0 22px;">Tu usuario es: <strong>{{ $usuario->email }}</strong></p>

    <p style="margin:0 0 22px;">
        <a href="{{ $urlInicio }}"
           style="display:inline-block;background:#f5b800;color:#121417;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:6px;">
            Ir a Ferretería Jokai
        </a>
    </p>

    <p style="margin:0;color:#6b7280;font-size:13px;">
        Autorizaste el tratamiento de tus datos personales para atender tus solicitudes.
    </p>
@endsection