<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class InvoiceReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Las páginas usan @vite: sin esto los tests pedirían haber compilado antes los assets.
        $this->withoutVite();
        $this->travelTo('2026-11-29 10:00');
        Storage::fake();
    }

    /** Lo que habría leído Claude de la factura de la imprenta de los ejemplos. */
    private function printerInvoice(array $overrides = []): array
    {
        return array_replace_recursive([
            'issuer' => ['name' => 'Imprenta Lumbre S.L.', 'tax_id' => 'B00682153', 'address' => 'Rúa dos Tipógrafos 8, 36201 Vigo (Pontevedra)'],
            'customer' => ['name' => 'Café Lontra S.L.', 'tax_id' => 'B00418723', 'address' => 'Rúa da Gaivota 14, 36202 Vigo (Pontevedra)'],
            'number' => 'IL-2026/0412',
            'issue_date' => '2026-11-03',
            'operation_date' => null,
            'lines' => [
                ['description' => 'Cartas de menú plastificadas A4', 'quantity' => 40, 'unit_price' => 3.25, 'amount' => 130],
                ['description' => 'Tarjetas de visita 350 g, a dos caras', 'quantity' => 500, 'unit_price' => 0.09, 'amount' => 45],
                ['description' => 'Flyers A5 temporada de castañas', 'quantity' => 1000, 'unit_price' => 0.068, 'amount' => 68],
            ],
            'tax_base' => 243,
            'vat_rate' => 21,
            'vat_amount' => 51.03,
            'total' => 294.03,
        ], $overrides);
    }

    /** Claude responde con los datos en la forma del esquema, sin llamar a la API de verdad. */
    private function claudeReads(array $data): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'text', 'text' => json_encode($data)]],
            'stop_reason' => 'end_turn',
            'usage' => ['input_tokens' => 3741, 'output_tokens' => 355],
        ])]);
    }

    private function sample(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(base_path("samples/{$name}")));
    }

    private function upload(string $name): Invoice
    {
        Livewire::test('pages::upload')
            ->set('document', $this->sample($name))
            ->call('read')
            ->assertHasNoErrors()
            ->assertRedirect(route('invoice', Invoice::latest('id')->first()));

        return Invoice::latest('id')->first();
    }

    public function test_a_pdf_goes_to_claude_as_a_document_and_waits_for_review(): void
    {
        $this->claudeReads($this->printerInvoice());

        $invoice = $this->upload('imprenta-lumbre.pdf');

        Http::assertSent(function (Request $request) {
            $content = $request['messages'][0]['content'];

            return $request->hasHeader('anthropic-version', '2026-10-21')
                && $request['model'] === 'claude-haiku-5-5'
                && $content[0]['type'] === 'document'
                && $content[0]['source']['media_type'] === 'application/pdf'
                && $request['output_config']['format']['type'] === 'json_schema';
        });

        $this->assertSame(InvoiceStatus::Review, $invoice->status);
        $this->assertSame(3741, $invoice->input_tokens);
        $this->assertSame('IL-2026/0412', $invoice->extraction['number']);
        Storage::assertExists($invoice->file_path);
    }

    public function test_a_photo_goes_as_an_image(): void
    {
        $this->claudeReads($this->printerInvoice());

        $this->upload('froitas-rosende.jpg');

        Http::assertSent(fn (Request $request) => $request['messages'][0]['content'][0]['type'] === 'image'
            && $request['messages'][0]['content'][0]['source']['media_type'] === 'image/jpeg');
    }

    public function test_an_invoice_that_adds_up_is_saved_in_cents_with_its_lines(): void
    {
        $this->claudeReads($this->printerInvoice());
        $invoice = $this->upload('imprenta-lumbre.pdf');

        Livewire::test('pages::invoice', ['invoice' => $invoice])
            ->assertHasNoErrors()
            ->call('save')
            ->assertRedirect(route('invoices'));

        $invoice->refresh();
        $this->assertSame(InvoiceStatus::Saved, $invoice->status);
        $this->assertSame(29403, $invoice->total);
        $this->assertSame([], $invoice->corrections);
        $this->assertSame([13000, 4500, 6800], $invoice->lines->pluck('amount')->all());
        $this->assertSame(0.068, $invoice->lines[2]->unit_price);
    }

    public function test_a_wrong_tax_id_blocks_saving_until_someone_corrects_it(): void
    {
        $this->claudeReads($this->printerInvoice(['issuer' => ['tax_id' => 'B-00682154']]));
        $invoice = $this->upload('imprenta-lumbre.pdf');

        Livewire::test('pages::invoice', ['invoice' => $invoice])
            ->assertHasErrors(['form.issuer_tax_id'])
            ->assertSee('debería ser «3»')
            ->call('save')
            ->assertNoRedirect()
            ->set('form.issuer_tax_id', 'B00682153')
            ->assertHasNoErrors()
            ->call('save')
            ->assertRedirect(route('invoices'));

        $this->assertSame(['issuer_tax_id'], $invoice->fresh()->corrections);
    }

    public function test_the_same_invoice_cannot_be_saved_twice(): void
    {
        $this->claudeReads($this->printerInvoice());
        Livewire::test('pages::invoice', ['invoice' => $this->upload('imprenta-lumbre.pdf')])->call('save');

        Livewire::test('pages::invoice', ['invoice' => $this->upload('imprenta-lumbre.pdf')])
            ->assertHasErrors(['form.number'])
            ->assertSee('La factura IL-2026/0412 de este emisor ya está guardada.');
    }

    public function test_lines_can_be_added_and_removed_while_reviewing(): void
    {
        $this->claudeReads($this->printerInvoice());
        $invoice = $this->upload('imprenta-lumbre.pdf');

        Livewire::test('pages::invoice', ['invoice' => $invoice])
            ->call('addLine')
            ->assertHasErrors(['form.lines.3.description', 'form.lines.3.unit_price'])
            ->call('removeLine', 3)
            ->assertHasNoErrors();
    }

    public function test_discarding_deletes_the_invoice_and_its_document(): void
    {
        $this->claudeReads($this->printerInvoice());
        $invoice = $this->upload('imprenta-lumbre.pdf');

        Livewire::test('pages::invoice', ['invoice' => $invoice])->call('discard')->assertRedirect(route('invoices'));

        $this->assertModelMissing($invoice);
        Storage::assertMissing($invoice->file_path);
    }

    public function test_if_claude_fails_nothing_is_kept(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response(['type' => 'error'], 500)]);

        Livewire::test('pages::upload')
            ->set('document', $this->sample('imprenta-lumbre.pdf'))
            ->call('read')
            ->assertHasErrors(['document'])
            ->assertSee('Claude ha respondido con un error 500.');

        $this->assertSame(0, Invoice::count());
        $this->assertSame([], Storage::allFiles('invoices'));
    }

    public function test_only_pdfs_and_images_are_accepted(): void
    {
        Http::fake();

        Livewire::test('pages::upload')
            ->set('document', UploadedFile::fake()->createWithContent('factura.txt', 'Total 100 €'))
            ->call('read')
            ->assertHasErrors(['document' => 'mimes']);

        Http::assertNothingSent();
    }

    public function test_the_list_shows_saved_invoices_and_the_ones_waiting(): void
    {
        $this->claudeReads($this->printerInvoice());
        Livewire::test('pages::invoice', ['invoice' => $this->upload('imprenta-lumbre.pdf')])->call('save');
        $this->upload('froitas-rosende.jpg');

        $this->get(route('invoices'))
            ->assertOk()
            ->assertSee('Imprenta Lumbre S.L.')
            ->assertSee('294,03 €')
            ->assertSee('froitas-rosende.jpg')
            ->assertSee('Por revisar');
    }
}
