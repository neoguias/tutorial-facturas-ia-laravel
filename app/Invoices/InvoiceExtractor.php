<?php

namespace App\Invoices;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Lee una factura con Claude. El PDF o la foto van tal cual en la petición, porque Claude
 * entiende los dos, y la respuesta llega con la forma exacta del esquema JSON.
 */
class InvoiceExtractor
{
    private const PROMPT = <<<'PROMPT'
        Lees facturas españolas, en PDF o en foto, y devuelves sus datos para registrarlas en la contabilidad.

        - Copia cada dato tal como aparece en la factura. No corrijas ni completes nada: si un NIF, un importe o una suma te parecen mal, devuélvelos igual, porque la aplicación los comprueba después.
        - Si un dato no aparece o no se puede leer, devuelve null en lugar de suponerlo.
        - El emisor es quien expide la factura y el cliente quien la recibe.
        - Las fechas van en formato AAAA-MM-DD. En las facturas españolas el día va antes que el mes.
        - Los importes y las cantidades van como números, con punto decimal y sin el símbolo del euro. En las facturas españolas el punto separa los miles y la coma los decimales.
        PROMPT;

    public function extract(string $path, string $mimeType): Extraction
    {
        $model = config('invoices.model');
        $started = hrtime(true);

        try {
            $response = Http::withHeaders([
                'x-api-key' => config('services.anthropic.key'),
                'anthropic-version' => '2026-10-21',
            ])
                ->timeout(120)
                ->retry([2000, 5000], when: fn ($exception) => $exception instanceof RequestException
                    && in_array($exception->response->status(), [429, 529]))
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => $model,
                    'max_tokens' => 8000,
                    'system' => self::PROMPT,
                    'messages' => [[
                        'role' => 'user',
                        'content' => [
                            $this->document($path, $mimeType),
                            ['type' => 'text', 'text' => 'Extrae los datos de esta factura.'],
                        ],
                    ]],
                    'output_config' => [
                        'effort' => 'low',
                        'format' => ['type' => 'json_schema', 'schema' => InvoiceSchema::get()],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new ExtractionFailed('No se ha podido conectar con Claude. Inténtalo de nuevo en un momento.');
        } catch (RequestException $exception) {
            report($exception);

            throw new ExtractionFailed("Claude ha respondido con un error {$exception->response->status()}. Inténtalo de nuevo en un momento.");
        }

        $milliseconds = (int) ((hrtime(true) - $started) / 1_000_000);

        if ($response->json('stop_reason') !== 'end_turn') {
            throw new ExtractionFailed('Claude no ha terminado de leer la factura ('.$response->json('stop_reason').').');
        }

        $text = collect($response->json('content'))->firstWhere('type', 'text')['text'] ?? '';

        return new Extraction(
            data: json_decode($text, true, flags: JSON_THROW_ON_ERROR),
            model: $response->json('model'),
            inputTokens: $response->json('usage.input_tokens'),
            outputTokens: $response->json('usage.output_tokens'),
            milliseconds: $milliseconds,
        );
    }

    /** Un PDF va como documento y una foto como imagen. */
    private function document(string $path, string $mimeType): array
    {
        return [
            'type' => $mimeType === 'application/pdf' ? 'document' : 'image',
            'source' => [
                'type' => 'base64',
                'media_type' => $mimeType,
                'data' => base64_encode(file_get_contents($path)),
            ],
        ];
    }
}
