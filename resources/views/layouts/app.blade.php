<!DOCTYPE html>
<html lang="es" data-wire-theme="megaflow">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Facturas' }} · {{ config('invoices.company.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-stone-800">
    <header class="border-b border-stone-200 bg-white">
        <nav class="mx-auto flex max-w-7xl items-center gap-6 px-4 py-3">
            <span class="font-semibold text-amber-800">{{ config('invoices.company.name') }}</span>
            <a href="{{ route('invoices') }}" wire:navigate class="text-sm hover:text-amber-800" wire:current.exact="font-semibold text-amber-800">Facturas</a>
            <a href="{{ route('upload') }}" wire:navigate class="text-sm hover:text-amber-800" wire:current="font-semibold text-amber-800">Subir factura</a>
        </nav>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8">
        {{ $slot }}
    </main>

    <x-wiretoast theme="megaflow" />
</body>
</html>
