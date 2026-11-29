<?php

return [

    // La empresa que recibe las facturas. Una factura a nombre de otro no se puede guardar.
    'company' => [
        'name' => 'Café Lontra S.L.',
        'tax_id' => 'B00418723',
    ],

    // Tipos de IVA vigentes: el general del artículo 90 de la Ley 37/1992 y los reducidos del artículo 91.
    'vat_rates' => [21, 10, 4],

    // Haiku basta para leer una factura de una página y es el más barato.
    'model' => env('INVOICES_MODEL', 'claude-haiku-5-5'),

    // Precio en dólares por millón de tokens, de https://platform.claude.com/docs/en/about-claude/pricing
    'prices' => [
        'claude-haiku-5-5' => ['input' => 0.10, 'output' => 0.50],
        'claude-sonnet-5-5' => ['input' => 2.00, 'output' => 10.00],
    ],

];
