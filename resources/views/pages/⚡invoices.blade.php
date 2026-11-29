<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Support\Amount;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Las facturas recibidas: primero las que esperan revisión y después las guardadas, de la
 * más reciente a la más antigua.
 */
new #[Title('Facturas')] class extends Component
{
    public function mount(): void
    {
        if ($notice = session('notice')) {
            $this->notify($notice);
        }
    }

    #[Computed]
    public function invoices()
    {
        return Invoice::query()
            ->orderBy('status')
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();
    }

    #[Computed]
    public function total(): int
    {
        return Invoice::reviewed()->sum('total');
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <div class="mr-auto">
            <h1 class="text-2xl font-semibold">Facturas recibidas</h1>
            <p class="text-sm text-stone-500">
                {{ $this->invoices->where('status', InvoiceStatus::Saved)->count() }} guardadas por un total de {{ Amount::euros($this->total) }}.
            </p>
        </div>
        <a href="{{ route('upload') }}" wire:navigate class="rounded bg-amber-800 px-3 py-2 text-sm font-medium text-white hover:bg-amber-900">Subir factura</a>
    </div>

    <x-wiretable>
        <x-slot:head>
            <x-wiretable.th>Factura</x-wiretable.th>
            <x-wiretable.th hide="md" shrink>Fecha</x-wiretable.th>
            <x-wiretable.th hide="lg" shrink align="right">Base</x-wiretable.th>
            <x-wiretable.th hide="lg" shrink align="right">IVA</x-wiretable.th>
            <x-wiretable.th shrink align="right">Total</x-wiretable.th>
            <x-wiretable.th hide="md" shrink>Estado</x-wiretable.th>
        </x-slot:head>

        @forelse ($this->invoices as $invoice)
            <x-wiretable.row :href="route('invoice', $invoice)" navigate wire:key="invoice-{{ $invoice->id }}">
                @if ($invoice->status === InvoiceStatus::Review)
                    <x-wiretable.td>
                        <x-wiretable.primary :title="$invoice->file_name" subtitle="Leída, falta revisarla" />
                    </x-wiretable.td>
                    <x-wiretable.td hide="md" shrink>—</x-wiretable.td>
                    <x-wiretable.td hide="lg" shrink align="right">—</x-wiretable.td>
                    <x-wiretable.td hide="lg" shrink align="right">—</x-wiretable.td>
                    <x-wiretable.td shrink align="right">—</x-wiretable.td>
                @else
                    <x-wiretable.td>
                        <x-wiretable.primary :title="$invoice->issuer_name" :subtitle="$invoice->number.' · '.$invoice->issuer_tax_id" />
                    </x-wiretable.td>
                    <x-wiretable.td hide="md" shrink>{{ $invoice->issue_date->format('d/m/Y') }}</x-wiretable.td>
                    <x-wiretable.td hide="lg" shrink align="right">{{ Amount::euros($invoice->tax_base) }}</x-wiretable.td>
                    <x-wiretable.td hide="lg" shrink align="right">{{ Amount::euros($invoice->vat_amount) }} <span class="text-xs text-stone-500">({{ $invoice->vat_rate }} %)</span></x-wiretable.td>
                    <x-wiretable.td shrink align="right" class="font-medium">{{ Amount::euros($invoice->total) }}</x-wiretable.td>
                @endif
                <x-wiretable.td hide="md" shrink>
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs font-medium',
                        'bg-amber-100 text-amber-900' => $invoice->status === InvoiceStatus::Review,
                        'bg-emerald-100 text-emerald-800' => $invoice->status === InvoiceStatus::Saved,
                    ])>{{ $invoice->status->label() }}</span>
                    @if ($invoice->corrections)
                        <div class="mt-1 text-xs text-stone-500">{{ count($invoice->corrections) === 1 ? '1 dato corregido' : count($invoice->corrections).' datos corregidos' }}</div>
                    @endif
                </x-wiretable.td>
            </x-wiretable.row>
        @empty
            <x-wiretable.empty colspan="6">Todavía no has subido ninguna factura.</x-wiretable.empty>
        @endforelse
    </x-wiretable>
</div>
