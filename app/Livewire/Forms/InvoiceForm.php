<?php

namespace App\Livewire\Forms;

use App\Enums\InvoiceStatus;
use App\Invoices\InvoiceValidator;
use App\Models\Invoice;
use App\Support\Amount;
use App\Support\TaxId;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Livewire\Form;

/**
 * El formulario de revisión. Todos los campos son texto, como los escribe una persona, y
 * se convierten a números y fechas al guardar.
 */
class InvoiceForm extends Form
{
    public string $number = '';

    public string $issue_date = '';

    public string $operation_date = '';

    public string $issuer_name = '';

    public string $issuer_tax_id = '';

    public string $issuer_address = '';

    public string $customer_name = '';

    public string $customer_tax_id = '';

    public string $customer_address = '';

    public array $lines = [];

    public string $tax_base = '';

    public string $vat_rate = '';

    public string $vat_amount = '';

    public string $total = '';

    /** Los campos del formulario con lo que ha leído el modelo. */
    public static function fromExtraction(array $data): array
    {
        return [
            'number' => (string) $data['number'],
            'issue_date' => (string) $data['issue_date'],
            'operation_date' => (string) $data['operation_date'],
            'issuer_name' => (string) $data['issuer']['name'],
            'issuer_tax_id' => (string) $data['issuer']['tax_id'],
            'issuer_address' => (string) $data['issuer']['address'],
            'customer_name' => (string) $data['customer']['name'],
            'customer_tax_id' => (string) $data['customer']['tax_id'],
            'customer_address' => (string) $data['customer']['address'],
            'lines' => array_map(fn (array $line) => [
                'description' => $line['description'],
                'quantity' => Amount::input($line['quantity']),
                'unit_price' => Amount::input($line['unit_price'], 2),
                'amount' => Amount::input($line['amount'], 2),
            ], $data['lines']),
            'tax_base' => Amount::input($data['tax_base'], 2),
            'vat_rate' => Amount::input($data['vat_rate']),
            'vat_amount' => Amount::input($data['vat_amount'], 2),
            'total' => Amount::input($data['total'], 2),
        ];
    }

    public function fillFromInvoice(Invoice $invoice): void
    {
        if ($invoice->status === InvoiceStatus::Review) {
            $this->fill(self::fromExtraction($invoice->extraction));

            return;
        }

        $this->fill([
            ...$invoice->only('number', 'issuer_name', 'issuer_tax_id', 'issuer_address', 'customer_name', 'customer_tax_id', 'customer_address'),
            'issue_date' => $invoice->issue_date->toDateString(),
            'operation_date' => (string) $invoice->operation_date?->toDateString(),
            'lines' => $invoice->lines->map(fn ($line) => [
                'description' => $line->description,
                'quantity' => Amount::input($line->quantity),
                'unit_price' => Amount::input($line->unit_price, 2),
                'amount' => Amount::input($line->amount / 100, 2),
            ])->all(),
            'tax_base' => Amount::input($invoice->tax_base / 100, 2),
            'vat_rate' => (string) $invoice->vat_rate,
            'vat_amount' => Amount::input($invoice->vat_amount / 100, 2),
            'total' => Amount::input($invoice->total / 100, 2),
        ]);
    }

    /** Pasa las comprobaciones y deja cada fallo como error de su campo. Devuelve si todo cuadra. */
    public function check(Invoice $invoice): bool
    {
        $this->resetErrorBag();

        $issues = app(InvoiceValidator::class)->check($this->all());

        if (! isset($issues['number']) && $this->isDuplicateOf($invoice)) {
            $issues['number'] = "La factura {$this->number} de este emisor ya está guardada.";
        }

        foreach ($issues as $field => $message) {
            $this->addError($field, $message);
        }

        return $issues === [];
    }

    public function store(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice->update([
                'status' => InvoiceStatus::Saved,
                'number' => trim($this->number),
                'issue_date' => $this->issue_date,
                'operation_date' => $this->operation_date ?: null,
                'issuer_name' => trim($this->issuer_name),
                'issuer_tax_id' => TaxId::normalize($this->issuer_tax_id),
                'issuer_address' => trim($this->issuer_address),
                'customer_name' => trim($this->customer_name),
                'customer_tax_id' => TaxId::normalize($this->customer_tax_id),
                'customer_address' => trim($this->customer_address),
                'tax_base' => Amount::cents($this->tax_base),
                'vat_rate' => (int) Amount::parse($this->vat_rate),
                'vat_amount' => Amount::cents($this->vat_amount),
                'total' => Amount::cents($this->total),
                'corrections' => $this->corrections($invoice->extraction),
                'reviewed_at' => now(),
            ]);

            $invoice->lines()->delete();

            foreach (array_values($this->lines) as $index => $line) {
                $invoice->lines()->create([
                    'position' => $index + 1,
                    'description' => trim($line['description']),
                    'quantity' => Amount::parse($line['quantity']),
                    'unit_price' => Amount::parse($line['unit_price']),
                    'amount' => Amount::cents($line['amount']),
                ]);
            }
        });
    }

    private function isDuplicateOf(Invoice $invoice): bool
    {
        return filled($this->number) && Invoice::reviewed()
            ->whereKeyNot($invoice->id)
            ->where('issuer_tax_id', TaxId::normalize($this->issuer_tax_id))
            ->where('number', trim($this->number))
            ->exists();
    }

    /** Los campos que una persona ha cambiado respecto a lo que leyó el modelo. */
    private function corrections(array $extraction): array
    {
        $read = Arr::dot(self::fromExtraction($extraction));
        $reviewed = Arr::dot($this->all());

        return collect(array_keys($read + $reviewed))
            ->filter(fn (string $field) => ($read[$field] ?? null) !== ($reviewed[$field] ?? null))
            ->values()
            ->all();
    }
}
