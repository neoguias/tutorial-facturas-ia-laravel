<?php

namespace App\Support;

/**
 * Los números de identificación fiscal españoles: el NIF de las personas, que es el DNI
 * con su letra, el NIE de los extranjeros y el de las sociedades y demás entidades, que
 * se sigue llamando CIF aunque oficialmente también es un NIF.
 */
final class TaxId
{
    private const DNI_LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    private const CONTROL_LETTERS = 'JABCDEFGHI';

    /** Quita espacios, puntos y guiones, y pasa las letras a mayúsculas: «b-00.418.723» es «B00418723». */
    public static function normalize(?string $value): string
    {
        return strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $value));
    }

    /** El carácter de control que corresponde a ese número, o null si no tiene la forma de ninguno. */
    public static function expectedControl(string $value): ?string
    {
        $value = self::normalize($value);

        // DNI: ocho cifras y una letra, el resto de dividir el número entre 23.
        if (preg_match('/^(\d{8})[A-Z]$/', $value, $match)) {
            return self::DNI_LETTERS[(int) $match[1] % 23];
        }

        // NIE: la X, la Y y la Z valen 0, 1 y 2, y después se calcula como un DNI.
        if (preg_match('/^([XYZ])(\d{7})[A-Z]$/', $value, $match)) {
            return self::DNI_LETTERS[(int) (strpos('XYZ', $match[1]).$match[2]) % 23];
        }

        // Entidades: la letra de la forma jurídica, siete cifras y un carácter de control.
        if (preg_match('/^([ABCDEFGHJNPQRSUVW])(\d{7})([0-9A-J])$/', $value, $match)) {
            $digit = self::entityDigit($match[2]);

            return match (true) {
                str_contains('NPQRSW', $match[1]) => self::CONTROL_LETTERS[$digit],
                str_contains('ABEH', $match[1]) => (string) $digit,
                default => ctype_digit($match[3]) ? (string) $digit : self::CONTROL_LETTERS[$digit],
            };
        }

        return null;
    }

    public static function isValid(?string $value): bool
    {
        $value = self::normalize($value);
        $control = self::expectedControl($value);

        return $control !== null && str_ends_with($value, $control);
    }

    /**
     * Las cifras de las posiciones pares se suman tal cual, las impares se doblan sumando
     * sus dígitos, y el control es lo que falta hasta la siguiente decena.
     */
    private static function entityDigit(string $digits): int
    {
        $sum = 0;

        foreach (str_split($digits) as $index => $digit) {
            $value = (int) $digit * ($index % 2 === 0 ? 2 : 1);
            $sum += intdiv($value, 10) + $value % 10;
        }

        return (10 - $sum % 10) % 10;
    }
}
