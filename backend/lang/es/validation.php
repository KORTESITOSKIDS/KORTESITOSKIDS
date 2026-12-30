<?php

return [
    'accepted' => 'Debes aceptar :attribute.',
    'between' => ['numeric' => ':Attribute debe estar entre :min y :max.'],
    'boolean' => ':Attribute debe ser sí o no.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña no es correcta.',
    'email' => ':Attribute no es válido.',
    'max' => ['string' => ':Attribute no puede tener más de :max caracteres.'],
    'min' => ['string' => ':Attribute debe tener al menos :min caracteres.'],
    'numeric' => ':Attribute debe ser un número.',
    'regex' => ':Attribute no tiene un formato válido.',
    'required' => 'Escribe :attribute.',
    'string' => ':Attribute debe ser texto.',
    'unique' => ':Attribute ya está registrado.',
    'uploaded' => 'No pudimos subir :attribute. Intenta con un archivo más liviano.',

    'custom' => [
        'phone_country_id' => [
            'required' => 'Elige el país del WhatsApp.',
            'integer' => 'Elige el país del WhatsApp.',
            'exists' => 'Ese país no está disponible.',
        ],
    ],

    'attributes' => [
        'name' => 'el nombre',
        'email' => 'el correo',
        'phone' => 'el WhatsApp',
        'password' => 'la contraseña',
        'image' => 'la imagen',
        'terms' => 'la autorización de tratamiento de datos',
    ],
];
