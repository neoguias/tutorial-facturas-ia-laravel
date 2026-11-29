<?php

namespace App\Support;

/**
 * Importes y cantidades como los escribe una persona en España, con coma decimal y punto
 * de miles, y como los guarda la base de datos, en céntimos.
 */
final class Amount
{
    /** «1.234,56», «1234,56» y «1234.56» son el mismo número. Devuelve null si no es un número. */
    public static function parse(?string $value): ?float
    {
        $value = str_replace([' ', '€'], '', trim((string) $value));

        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $value)) {
            $value = str_replace('.', '', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    public static function cents(?string $value): ?int
    {
        $number = self::parse($value);

        return $number === null ? null : (int) round($number * 100);
    }

    /** Un número para un campo del formulario: «0,068», «40» o, con dos decimales, «130,00». */
    public static function input(int|float|null $value, int $decimals = 0): string
    {
        if ($value === null) {
            return '';
        }

        $text = rtrim(rtrim(number_format($value, 4, ',', ''), '0'), ',');
        $current = str_contains($text, ',') ? strlen(strrchr($text, ',')) - 1 : 0;

        return $current >= $decimals ? $text : number_format($value, $decimals, ',', '');
    }

    /** Un importe en céntimos para leerlo: «1.234,56 €». */
    public static function euros(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.').' €';
    }

    /** Una cantidad para leerla: «1.000» o «2,5». */
    public static function quantity(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
    }
}
