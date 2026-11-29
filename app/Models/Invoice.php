<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Invoice extends Model
{
    protected $fillable = [
        'status', 'file_path', 'file_name', 'mime_type', 'model', 'input_tokens', 'output_tokens', 'duration_ms',
        'extraction', 'corrections', 'number', 'issue_date', 'operation_date',
        'issuer_name', 'issuer_tax_id', 'issuer_address', 'customer_name', 'customer_tax_id', 'customer_address',
        'tax_base', 'vat_rate', 'vat_amount', 'total', 'reviewed_at',
    ];

    protected $attributes = ['status' => 'review'];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'extraction' => 'array',
            'corrections' => 'array',
            'issue_date' => 'date',
            'operation_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /** Al borrar una factura se borra también el documento. */
    protected static function booted(): void
    {
        static::deleted(fn (Invoice $invoice) => Storage::delete($invoice->file_path));
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('position');
    }

    public function scopeReviewed(Builder $query): void
    {
        $query->where('status', InvoiceStatus::Saved);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /** Lo que costó leerla, en dólares, con los precios de config/invoices.php. */
    public function cost(): ?float
    {
        $price = config("invoices.prices.{$this->model}");

        return $price
            ? ($this->input_tokens * $price['input'] + $this->output_tokens * $price['output']) / 1_000_000
            : null;
    }
}
