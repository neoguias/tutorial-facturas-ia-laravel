<?php

// Solo los mensajes que usa la subida de facturas. Para el resto, publica los ficheros de idioma completos.
return [
    'required' => 'Elige :attribute.',
    'file' => ':Attribute tiene que ser un archivo.',
    'uploaded' => 'No se ha podido subir :attribute.',
    'mimes' => ':Attribute tiene que ser un PDF o una imagen JPG, PNG o WebP.',
    'max' => ['file' => ':Attribute no puede pasar de :max KB.'],

    'attributes' => [
        'document' => 'la factura',
    ],
];
