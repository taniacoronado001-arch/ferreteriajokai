<?php

/*
| Mensajes de validación en español para las reglas que usa el sitio.
| Si usas una regla que no está aquí, Laravel muestra el mensaje en inglés.
*/

return [
    'accepted' => 'Debes aceptar este campo.',
    'array' => 'El campo :attribute debe ser una lista.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña no es correcta.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'different' => 'El campo :attribute y :other deben ser diferentes.',
    'email' => 'Escribe un correo electrónico válido.',
    'exists' => 'El valor seleccionado en :attribute no es válido.',
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
    ],
    'min' => [
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => 'El campo :attribute debe ser un número.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'required_if' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'Ya existe un registro con ese valor en :attribute.',

    // Reglas de Password::min(8)->letters()->numbers()
    'password' => [
        'letters' => 'La contraseña debe incluir al menos una letra.',
        'mixed' => 'La contraseña debe incluir mayúsculas y minúsculas.',
        'numbers' => 'La contraseña debe incluir al menos un número.',
        'symbols' => 'La contraseña debe incluir al menos un símbolo.',
        'uncompromised' => 'Esa contraseña apareció en una filtración de datos. Elige otra.',
    ],

    // Mensajes propios para un campo y una regla concretos.
    'custom' => [
        'email' => ['unique' => 'Ya existe una cuenta con ese correo electrónico.'],
        'documento' => ['unique' => 'Ya existe una cuenta con ese documento.'],
        'nombre_sucursal' => ['unique' => 'Ya existe una sucursal con ese nombre.'],
    ],

    // Nombres legibles de los campos (reemplazan a :attribute).
    'attributes' => [
        'nombre_usuario' => 'nombre',
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'password_actual' => 'contraseña actual',
        'telefono' => 'teléfono',
        'documento' => 'documento',
        'razon_social' => 'razón social',
        'direccion' => 'dirección',
        'id_municipio' => 'municipio',
        'id_tipo_usuario' => 'tipo de persona',
        'id_rol' => 'rol',
        'id_sucursal' => 'sucursal',
        'nombre_sucursal' => 'nombre de la sucursal',
        'direccion_sucursal' => 'dirección de la sucursal',
        'telefono_sucursal' => 'teléfono de la sucursal',
        'whatsapp_sucursal' => 'WhatsApp de la sucursal',
        'horario_atencion' => 'horario de atención',
        'id_usuario_administrador' => 'administrador de la sucursal',
        'estado' => 'estado',
        'acepta_datos' => 'autorización de datos',
    ],
];