<?php

use App\Enums\InvoiceStatus;
use App\Livewire\Forms\InvoiceForm;
use App\Models\Invoice;
use Livewire\Component;

/**
 * La revisión de una factura: el documento a un lado y, al otro, lo que ha leído el modelo
 * con las comprobaciones que han fallado marcadas en rojo.
 */
new class extends Component
{
    public Invoice $invoice;

    public InvoiceForm $form;

    public function mount(): void
    {
        $this->form->fillFromInvoice($this->invoice);
        $this->form->check($this->invoice);
    }

    public function render()
    {
        return $this->view()->title('Factura '.$this->form->number);
    }

    public function updated(): void
    {
        $this->form->check($this->invoice);
    }

    public function addLine(): void
    {
        $this->form->lines[] = ['description' => '', 'quantity' => '1', 'unit_price' => '', 'amount' => ''];
        $this->form->check($this->invoice);
    }

    public function removeLine(int $index): void
    {
        unset($this->form->lines[$index]);
        $this->form->lines = array_values($this->form->lines);
        $this->form->check($this->invoice);
    }

    public function save(): void
    {
        if (! $this->form->check($this->invoice)) {
            $this->notify('Corrige lo que está en rojo antes de guardar.', 'error');

            return;
        }

        $this->form->store($this->invoice);

        session()->flash('notice', "Factura {$this->invoice->number} de {$this->invoice->issuer_name} guardada.");
        $this->redirectRoute('invoices', navigate: true);
    }

    public function discard(): void
    {
        $this->invoice->delete();

        session()->flash('notice', 'Factura descartada.');
        $this->redirectRoute('invoices', navigate: true);
    }
};
?>

<div class="grid gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
    <section class="lg:sticky lg:top-6 lg:self-start">
        <a href="{{ route('invoices') }}" wire:navigate class="text-sm text-stone-500 hover:text-amber-800">← Facturas</a>
        <div class="mt-3 overflow-hidden rounded-lg border border-stone-200 bg-white">
            @if ($invoice->isImage())
                <img src="{{ route('invoice.document', $invoice) }}" alt="{{ $invoice->file_name }}" class="w-full">
            @else
                <iframe src="{{ route('invoice.document', $invoice) }}#navpanes=0&view=FitH" title="{{ $invoice->file_name }}" class="h-[80vh] w-full"></iframe>
            @endif
        </div>
        <p class="mt-2 text-xs text-stone-500">
            Leída por {{ $invoice->model }} en {{ number_format($invoice->duration_ms / 1000, 1, ',', '.') }} s,
            con {{ number_format($invoice->input_tokens, 0, ',', '.') }} tokens de entrada y {{ number_format($invoice->output_tokens, 0, ',', '.') }} de salida
            @if ($invoice->cost() !== null) ({{ number_format($invoice->cost(), 4, ',', '.') }} $)@endif.
        </p>
    </section>

    <form wire:submit="save" class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">{{ $invoice->status === InvoiceStatus::Review ? 'Revisa la factura' : 'Factura guardada' }}</h1>
            <p class="text-sm text-stone-500">{{ $invoice->file_name }}</p>
        </div>

        @if ($errors->isEmpty())
            <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                Los NIF son válidos y las cuentas cuadran. Compara los datos con el documento antes de guardar.
            </p>
        @else
            <p class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $errors->count() === 1 ? 'Hay un dato que no cuadra.' : "Hay {$errors->count()} datos que no cuadran." }}
                Compáralo con el documento y corrígelo, o descarta la factura si el error es suyo.
            </p>
        @endif

        <fieldset class="grid gap-4 sm:grid-cols-3">
            <x-field label="Número" name="form.number" />
            <x-field label="Fecha" name="form.issue_date" type="date" />
            <x-field label="Fecha de la operación" name="form.operation_date" type="date" />
        </fieldset>

        @foreach (['issuer' => 'Emisor', 'customer' => 'Cliente'] as $party => $legend)
            <fieldset class="grid gap-4 sm:grid-cols-3">
                <legend class="mb-2 text-sm font-semibold uppercase tracking-wide text-stone-500">{{ $legend }}</legend>
                <x-field label="Nombre o razón social" name="form.{{ $party }}_name" class="sm:col-span-2" />
                <x-field label="NIF" name="form.{{ $party }}_tax_id" />
                <x-field label="Domicilio" name="form.{{ $party }}_address" class="sm:col-span-3" />
            </fieldset>
        @endforeach

        <fieldset>
            <legend class="mb-2 text-sm font-semibold uppercase tracking-wide text-stone-500">Líneas</legend>
            <div class="hidden grid-cols-[minmax(0,1fr)_5rem_6rem_7rem_1.5rem] gap-2 pb-1 text-sm text-stone-600 sm:grid">
                <span>Descripción</span><span>Cantidad</span><span>Precio</span><span>Importe</span>
            </div>
            <div class="space-y-3 sm:space-y-2">
                @foreach ($form->lines as $index => $line)
                    <div wire:key="line-{{ $index }}" class="grid grid-cols-3 items-start gap-2 sm:grid-cols-[minmax(0,1fr)_5rem_6rem_7rem_1.5rem]">
                        <x-field label="Descripción" name="form.lines.{{ $index }}.description" compact class="col-span-3 sm:col-span-1" />
                        <x-field label="Cantidad" name="form.lines.{{ $index }}.quantity" compact />
                        <x-field label="Precio" name="form.lines.{{ $index }}.unit_price" compact />
                        <x-field label="Importe" name="form.lines.{{ $index }}.amount" compact />
                        <button type="button" wire:click="removeLine({{ $index }})" aria-label="Quitar la línea" class="py-1.5 text-lg leading-none text-stone-400 hover:text-red-700">×</button>
                    </div>
                @endforeach
            </div>
            @error('form.lines') <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
            <button type="button" wire:click="addLine" class="mt-3 text-sm text-amber-800 hover:underline">Añadir línea</button>
        </fieldset>

        <fieldset class="grid gap-4 sm:grid-cols-4">
            <legend class="mb-2 text-sm font-semibold uppercase tracking-wide text-stone-500">Totales</legend>
            <x-field label="Base imponible" name="form.tax_base" />
            <x-field label="Tipo de IVA (%)" name="form.vat_rate" />
            <x-field label="Cuota de IVA" name="form.vat_amount" />
            <x-field label="Total" name="form.total" />
        </fieldset>

        <div class="flex items-center gap-3 border-t border-stone-200 pt-6">
            <button type="submit" @disabled($errors->isNotEmpty())
                class="rounded bg-amber-800 px-4 py-2 text-sm font-medium text-white hover:bg-amber-900 disabled:cursor-not-allowed disabled:opacity-50">
                {{ $invoice->status === InvoiceStatus::Review ? 'Guardar factura' : 'Guardar cambios' }}
            </button>
            <button type="button" x-on:click="Wiremodal.open('discard').then(result => result === 'confirmed' && $wire.discard())"
                class="rounded border border-stone-300 px-4 py-2 text-sm hover:bg-stone-100">
                Descartar
            </button>
        </div>
    </form>

    <x-wiremodal name="discard" title="¿Descartar esta factura?" size="sm">
        <x-slot:body>
            <p class="text-sm text-stone-600">Se borrarán el documento y los datos leídos. Si el error está en la propia factura, pide al proveedor que te mande una corregida.</p>
        </x-slot:body>
        <x-slot:footer>
            <button type="button" data-wm-dismiss class="rounded border border-stone-300 px-4 py-2 text-sm hover:bg-stone-50">Cancelar</button>
            <button type="button" onclick="Wiremodal.close('discard', 'confirmed')" class="rounded bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800">Descartar</button>
        </x-slot:footer>
    </x-wiremodal>
</div>
