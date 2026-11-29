<?php

use App\Invoices\ExtractionFailed;
use App\Invoices\InvoiceExtractor;
use App\Models\Invoice;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Sube una factura en PDF o en foto, se la pasa a Claude y lleva a la pantalla de revisión
 * con lo que ha leído.
 */
new #[Title('Subir factura')] class extends Component
{
    use WithFileUploads;

    #[Validate(['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:8192'])]
    public $document;

    public function read(InvoiceExtractor $extractor): void
    {
        $this->validate();

        $path = $this->document->store('invoices');

        try {
            $extraction = $extractor->extract(Storage::path($path), $this->document->getMimeType());
        } catch (ExtractionFailed $exception) {
            Storage::delete($path);
            $this->addError('document', $exception->getMessage());

            return;
        }

        $invoice = Invoice::create([
            'file_path' => $path,
            'file_name' => $this->document->getClientOriginalName(),
            'mime_type' => $this->document->getMimeType(),
            'model' => $extraction->model,
            'input_tokens' => $extraction->inputTokens,
            'output_tokens' => $extraction->outputTokens,
            'duration_ms' => $extraction->milliseconds,
            'extraction' => $extraction->data,
        ]);

        $this->redirectRoute('invoice', $invoice, navigate: true);
    }
};
?>

<div class="mx-auto max-w-xl">
    <h1 class="text-2xl font-semibold">Subir factura</h1>
    <p class="mt-1 text-sm text-stone-500">Sube el PDF o una foto de la factura. Claude leerá sus datos y después los revisarás antes de guardarla.</p>

    <form wire:submit="read" class="mt-6 space-y-4">
        <label class="flex cursor-pointer flex-col items-center gap-2 rounded-lg border-2 border-dashed border-stone-300 bg-white px-6 py-10 text-center hover:border-amber-700">
            <input type="file" wire:model="document" accept="application/pdf,image/jpeg,image/png,image/webp" class="sr-only">
            @if ($document)
                <span class="font-medium">{{ $document->getClientOriginalName() }}</span>
                <span class="text-xs text-stone-500">{{ number_format($document->getSize() / 1024, 0, ',', '.') }} KB · pulsa para cambiarla</span>
            @else
                <span class="font-medium">Elige la factura</span>
                <span class="text-xs text-stone-500">PDF, JPG, PNG o WebP de hasta 8 MB</span>
            @endif
            <span wire:loading wire:target="document" class="text-xs text-stone-500">Subiendo…</span>
        </label>
        @error('document') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

        <button type="submit" wire:loading.attr="disabled" wire:target="document,read"
            class="w-full rounded bg-amber-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-amber-900 disabled:opacity-50">
            <span wire:loading.remove wire:target="read">Leer la factura</span>
            <span wire:loading wire:target="read">Leyendo la factura…</span>
        </button>
    </form>
</div>
