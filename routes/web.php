<?php

use App\Models\Invoice;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::livewire('/', 'pages::invoices')->name('invoices');
Route::livewire('/facturas/subir', 'pages::upload')->name('upload');
Route::livewire('/facturas/{invoice}', 'pages::invoice')->name('invoice');

Route::get('/facturas/{invoice}/documento', fn (Invoice $invoice) => Storage::response($invoice->file_path, $invoice->file_name))
    ->name('invoice.document');
