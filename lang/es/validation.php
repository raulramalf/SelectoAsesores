<?php

// Mensajes de validación en español (la web pública está en español).
// Lo que no esté aquí cae al inglés de Laravel (APP_FALLBACK_LOCALE=en).

return [
    'accepted'             => 'Debes aceptar este campo.',
    'array'                => 'El campo :attribute debe ser una lista.',
    'boolean'              => 'El campo :attribute debe ser verdadero o falso.',
    'confirmed'            => 'La confirmación de :attribute no coincide.',
    'current_password'     => 'La contraseña no es correcta.',
    'date'                 => 'El campo :attribute no es una fecha válida.',
    'date_format'          => 'El campo :attribute no tiene el formato :format.',
    'after'                => 'El campo :attribute debe ser una fecha posterior a :date.',
    'after_or_equal'       => 'El campo :attribute debe ser una fecha igual o posterior a :date.',
    'email'                => 'Indica un email válido.',
    'exists'               => 'El valor de :attribute no es válido.',
    'image'                => 'El campo :attribute debe ser una imagen.',
    'in'                   => 'El valor de :attribute no es válido.',
    'integer'              => 'El campo :attribute debe ser un número entero.',
    'mimes'                => 'El campo :attribute debe ser un archivo de tipo: :values.',
    'nullable'             => 'El campo :attribute admite vacío.',
    'numeric'              => 'El campo :attribute debe ser un número.',
    'required'             => 'El campo :attribute es obligatorio.',
    'string'               => 'El campo :attribute debe ser texto.',
    'unique'               => 'Ya existe un registro con ese :attribute.',
    'url'                  => 'El campo :attribute no es una URL válida.',

    'max' => [
        'array'   => 'El campo :attribute no puede tener más de :max elementos.',
        'file'    => 'El archivo :attribute no puede pesar más de :max KB.',
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'string'  => 'El campo :attribute no puede tener más de :max caracteres.',
    ],
    'min' => [
        'array'   => 'El campo :attribute debe tener al menos :min elementos.',
        'file'    => 'El archivo :attribute debe pesar al menos :min KB.',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string'  => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'between' => [
        'numeric' => 'El campo :attribute debe estar entre :min y :max.',
        'string'  => 'El campo :attribute debe tener entre :min y :max caracteres.',
    ],

    'password' => [
        'letters'       => 'La contraseña debe incluir al menos una letra.',
        'mixed'         => 'La contraseña debe incluir mayúsculas y minúsculas.',
        'numbers'       => 'La contraseña debe incluir al menos un número.',
        'symbols'       => 'La contraseña debe incluir al menos un símbolo.',
        'uncompromised' => 'Esa contraseña ha aparecido en una filtración de datos. Elige otra.',
    ],

    'custom' => [],

    'attributes' => [
        'name'          => 'nombre',
        'email'         => 'email',
        'phone'         => 'teléfono',
        'contact'       => 'teléfono o email',
        'subject'       => 'asunto',
        'message'       => 'mensaje',
        'reason'        => 'motivo',
        'date'          => 'fecha',
        'description'   => 'descripción',
        'consent'       => 'consentimiento',
        'password'      => 'contraseña',
        'ingresos'      => 'ingresos',
        'gastos'        => 'gastos',
    ],
];
