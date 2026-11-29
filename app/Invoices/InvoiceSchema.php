<?php

namespace App\Invoices;

/**
 * La forma de la respuesta. En modo estricto todas las propiedades van en required y las
 * que pueden faltar admiten null, así que el modelo nunca se salta un campo.
 */
final class InvoiceSchema
{
    public static function get(): array
    {
        return self::object([
            'issuer' => self::party('Quien expide la factura.'),
            'customer' => self::party('Quien recibe la factura.'),
            'number' => self::nullable('string', 'Número de factura, con su serie si la tiene.'),
            'issue_date' => self::nullable('string', 'Fecha de expedición, AAAA-MM-DD.'),
            'operation_date' => self::nullable('string', 'Fecha de la operación o de la entrega, AAAA-MM-DD, solo si la factura indica una distinta de la de expedición.'),
            'lines' => [
                'type' => 'array',
                'items' => self::object([
                    'description' => ['type' => 'string'],
                    'quantity' => self::nullable('number'),
                    'unit_price' => self::nullable('number', 'Precio por unidad sin IVA.'),
                    'amount' => self::nullable('number', 'Importe de la línea sin IVA.'),
                ]),
            ],
            'tax_base' => self::nullable('number', 'Base imponible.'),
            'vat_rate' => self::nullable('number', 'Tipo de IVA en tanto por ciento, por ejemplo 21.'),
            'vat_amount' => self::nullable('number', 'Cuota de IVA.'),
            'total' => self::nullable('number', 'Total de la factura.'),
        ]);
    }

    private static function party(string $description): array
    {
        return self::object([
            'name' => self::nullable('string', 'Nombre y apellidos o razón social del titular, no el nombre comercial.'),
            'tax_id' => self::nullable('string', 'NIF, NIE o CIF tal como aparece impreso.'),
            'address' => self::nullable('string', 'Domicilio completo en una línea.'),
        ], $description);
    }

    private static function object(array $properties, ?string $description = null): array
    {
        return array_filter([
            'type' => 'object',
            'description' => $description,
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ], fn ($value) => $value !== null);
    }

    private static function nullable(string $type, ?string $description = null): array
    {
        return array_filter(['type' => [$type, 'null'], 'description' => $description]);
    }
}
