<?php

namespace App\Invoices;

/** Los datos que el modelo ha leído de una factura y lo que ha costado leerlos. */
final readonly class Extraction
{
    public function __construct(
        public array $data,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public int $milliseconds,
    ) {}
}
