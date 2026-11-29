<?php

namespace Tests\Feature;

use App\Invoices\InvoiceValidator;
use Tests\TestCase;

class InvoiceValidatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-29 10:00');
    }

    /** La factura de la imprenta de los ejemplos, con los campos como los escribe el formulario. */
    private function invoice(array $overrides = []): array
    {
        return array_replace([
            'number' => 'IL-2026/0412',
            'issue_date' => '2026-11-03',
            'operation_date' => '',
            'issuer_name' => 'Imprenta Lumbre S.L.',
            'issuer_tax_id' => 'B00682153',
            'issuer_address' => 'Rúa dos Tipógrafos 8, 36201 Vigo (Pontevedra)',
            'customer_name' => 'Café Lontra S.L.',
            'customer_tax_id' => 'B00418723',
            'customer_address' => 'Rúa da Gaivota 14, 36202 Vigo (Pontevedra)',
            'lines' => [
                ['description' => 'Cartas de menú plastificadas A4', 'quantity' => '40', 'unit_price' => '3,25', 'amount' => '130,00'],
                ['description' => 'Tarjetas de visita 350 g, a dos caras', 'quantity' => '500', 'unit_price' => '0,09', 'amount' => '45,00'],
                ['description' => 'Flyers A5 temporada de castañas', 'quantity' => '1000', 'unit_price' => '0,068', 'amount' => '68,00'],
            ],
            'tax_base' => '243,00',
            'vat_rate' => '21',
            'vat_amount' => '51,03',
            'total' => '294,03',
        ], $overrides);
    }

    private function check(array $overrides = []): array
    {
        return app(InvoiceValidator::class)->check($this->invoice($overrides));
    }

    public function test_an_invoice_that_adds_up_has_no_issues(): void
    {
        $this->assertSame([], $this->check());
    }

    public function test_it_says_which_control_character_a_tax_id_should_have(): void
    {
        $issues = $this->check(['issuer_tax_id' => 'B-00682154']);

        $this->assertSame(['issuer_tax_id' => 'El carácter de control no cuadra: con estos números debería ser «3».'], $issues);
    }

    public function test_the_invoice_has_to_be_addressed_to_the_company(): void
    {
        $issues = $this->check(['customer_tax_id' => '12345678Z']);

        $this->assertSame('La factura no va a nombre de Café Lontra S.L. (B00418723).', $issues['customer_tax_id']);
    }

    public function test_each_line_is_quantity_times_price(): void
    {
        $lines = $this->invoice()['lines'];
        $lines[2]['amount'] = '86,00';

        $issues = $this->check(['lines' => $lines, 'tax_base' => '261,00', 'vat_amount' => '54,81', 'total' => '315,81']);

        $this->assertSame(['lines.2.amount' => '1.000 × 0,068 € son 68,00 €, no 86,00 €.'], $issues);
    }

    public function test_the_lines_add_up_to_the_tax_base(): void
    {
        $this->assertSame(['tax_base' => 'Las líneas suman 243,00 €, no 234,00 €.'], $this->check(['tax_base' => '234,00', 'vat_amount' => '49,14', 'total' => '283,14']));
    }

    public function test_the_vat_is_one_of_the_spanish_rates_and_matches_the_base(): void
    {
        $this->assertSame('El IVA tiene que ser del 21 %, del 10 % o del 4 %.', $this->check(['vat_rate' => '7'])['vat_rate']);
        $this->assertSame(['vat_amount' => 'El 21 % de 243,00 € son 51,03 €, no 24,30 €.', 'total' => 'Base imponible más IVA son 267,30 €, no 294,03 €.'], $this->check(['vat_amount' => '24,30']));
        $this->assertSame([], $this->check(['vat_amount' => '51,04', 'total' => '294,04']));
    }

    public function test_the_tax_base_plus_vat_is_the_total(): void
    {
        $this->assertSame(['total' => 'Base imponible más IVA son 294,03 €, no 249,03 €.'], $this->check(['total' => '249,03']));
    }

    public function test_dates_have_to_exist_and_cannot_be_in_the_future(): void
    {
        $this->assertSame(['issue_date' => 'No es una fecha válida.'], $this->check(['issue_date' => '2026-11-31']));
        $this->assertSame(['issue_date' => 'Es posterior a hoy.'], $this->check(['issue_date' => '2026-12-01']));
        $this->assertSame(['operation_date' => 'Es posterior a hoy.'], $this->check(['operation_date' => '2027-01-03']));
    }

    public function test_what_is_missing_is_reported_field_by_field(): void
    {
        $issues = $this->check(['number' => '', 'issuer_address' => ' ', 'lines' => [], 'tax_base' => '', 'vat_amount' => '0', 'total' => '0']);

        $this->assertSame('Falta el número de factura.', $issues['number']);
        $this->assertSame('Falta el domicilio del emisor.', $issues['issuer_address']);
        $this->assertSame('La factura no tiene líneas.', $issues['lines']);
        $this->assertSame('Falta la base imponible.', $issues['tax_base']);
    }
}
