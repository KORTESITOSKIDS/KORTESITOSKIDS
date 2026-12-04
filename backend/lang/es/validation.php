<?php

return [
    'accepted' => 'Debes aceptar :attribute.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'email' => ':Attribute no es válido.',
    'max' => ['string' => ':Attribute no puede tener más de :max caracteres.'],
    'min' => ['string' => ':Attribute debe tener al menos :min caracteres.'],
    'regex' => ':Attribute no tiene un formato válido.',
    'required' => 'Escribe :attribute.',
    'string' => ':Attribute debe ser texto.',
    'unique' => ':Attribute ya está registrado.',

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
        'terms' => 'la autorización de tratamiento de datos',
    ],
];
