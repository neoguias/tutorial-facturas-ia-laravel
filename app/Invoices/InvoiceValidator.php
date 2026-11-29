<?php

namespace App\Invoices;

use App\Support\Amount;
use App\Support\TaxId;

/**
 * Las comprobaciones que no se dejan al modelo: los NIF, las fechas y las cuentas. Recibe
 * los campos del formulario como texto y devuelve los fallos con el nombre de cada campo.
 */
class InvoiceValidator
{
    private array $issues = [];

    /** @return array<string, string> */
    public function check(array $invoice): array
    {
        $this->issues = [];

        if (blank($invoice['number'])) {
            $this->fail('number', 'Falta el número de factura.');
        }

        $this->checkParty($invoice, 'issuer', 'del emisor');
        $this->checkParty($invoice, 'customer', 'del cliente');
        $this->checkCustomerIsUs($invoice['customer_tax_id']);
        $this->checkDates($invoice);
        $this->checkAmounts($invoice);

        return $this->issues;
    }

    private function checkParty(array $invoice, string $party, string $whose): void
    {
        if (blank($invoice["{$party}_name"])) {
            $this->fail("{$party}_name", "Falta el nombre {$whose}.");
        }

        if (blank($invoice["{$party}_address"])) {
            $this->fail("{$party}_address", "Falta el domicilio {$whose}.");
        }

        $taxId = $invoice["{$party}_tax_id"];
        $control = TaxId::expectedControl($taxId);

        if (blank($taxId)) {
            $this->fail("{$party}_tax_id", "Falta el NIF {$whose}.");
        } elseif ($control === null) {
            $this->fail("{$party}_tax_id", 'No tiene la forma de un NIF, un NIE ni un CIF español.');
        } elseif (! TaxId::isValid($taxId)) {
            $this->fail("{$party}_tax_id", "El carácter de control no cuadra: con estos números debería ser «{$control}».");
        }
    }

    private function checkCustomerIsUs(?string $taxId): void
    {
        $company = config('invoices.company');

        if (TaxId::isValid($taxId) && TaxId::normalize($taxId) !== $company['tax_id']) {
            $this->fail('customer_tax_id', "La factura no va a nombre de {$company['name']} ({$company['tax_id']}).");
        }
    }

    private function checkDates(array $invoice): void
    {
        if (blank($invoice['issue_date'])) {
            $this->fail('issue_date', 'Falta la fecha de la factura.');
        } else {
            $this->checkDate('issue_date', $invoice['issue_date']);
        }

        if (filled($invoice['operation_date'])) {
            $this->checkDate('operation_date', $invoice['operation_date']);
        }
    }

    private function checkDate(string $field, string $value): void
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) || ! checkdate($parts[2], $parts[3], $parts[1])) {
            $this->fail($field, 'No es una fecha válida.');
        } elseif ($value > today()->toDateString()) {
            $this->fail($field, 'Es posterior a hoy.');
        }
    }

    private function checkAmounts(array $invoice): void
    {
        if ($invoice['lines'] === []) {
            $this->fail('lines', 'La factura no tiene líneas.');
        }

        $sum = 0;

        foreach ($invoice['lines'] as $index => $line) {
            $amount = $this->checkLine("lines.{$index}", $line);
            $sum = $amount === null || $sum === null ? null : $sum + $amount;
        }

        $base = $this->cents($invoice, 'tax_base', 'la base imponible');
        $vat = $this->cents($invoice, 'vat_amount', 'la cuota de IVA');
        $total = $this->cents($invoice, 'total', 'el total');
        $rate = Amount::parse($invoice['vat_rate']);
        $rates = config('invoices.vat_rates');

        if ($sum !== null && $base !== null && $sum !== $base) {
            $this->fail('tax_base', 'Las líneas suman '.Amount::euros($sum).', no '.Amount::euros($base).'.');
        }

        if ($rate === null) {
            $this->fail('vat_rate', 'Falta el tipo de IVA.');
        } elseif (! in_array($rate, $rates)) {
            $this->fail('vat_rate', 'El IVA tiene que ser '.collect($rates)->map(fn ($rate) => "del {$rate} %")->join(', ', ' o ').'.');
        } elseif ($base !== null && $vat !== null) {
            $expected = (int) round($base * $rate / 100);

            if (abs($expected - $vat) > 1) {
                $this->fail('vat_amount', "El {$rate} % de ".Amount::euros($base).' son '.Amount::euros($expected).', no '.Amount::euros($vat).'.');
            }
        }

        if ($base !== null && $vat !== null && $total !== null && $base + $vat !== $total) {
            $this->fail('total', 'Base imponible más IVA son '.Amount::euros($base + $vat).', no '.Amount::euros($total).'.');
        }
    }

    /** Comprueba una línea y devuelve su importe en céntimos, o null si no se puede leer. */
    private function checkLine(string $key, array $line): ?int
    {
        if (blank($line['description'])) {
            $this->fail("{$key}.description", 'Falta la descripción.');
        }

        $quantity = Amount::parse($line['quantity']);
        $price = Amount::parse($line['unit_price']);
        $amount = Amount::cents($line['amount']);

        foreach (['quantity' => $quantity, 'unit_price' => $price, 'amount' => $amount] as $field => $value) {
            if ($value === null) {
                $this->fail("{$key}.{$field}", 'No es un número.');
            }
        }

        if ($quantity !== null && $price !== null && $amount !== null) {
            $expected = (int) round($quantity * $price * 100);

            if (abs($expected - $amount) > 1) {
                $this->fail("{$key}.amount", Amount::quantity($quantity).' × '.Amount::input($price, 2).' € son '.Amount::euros($expected).', no '.Amount::euros($amount).'.');
            }
        }

        return $amount;
    }

    private function cents(array $invoice, string $field, string $name): ?int
    {
        $cents = Amount::cents($invoice[$field]);

        if ($cents === null) {
            $this->fail($field, blank($invoice[$field]) ? "Falta {$name}." : 'No es un número.');
        }

        return $cents;
    }

    private function fail(string $field, string $message): void
    {
        $this->issues[$field] ??= $message;
    }
}
