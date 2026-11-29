<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('review');

            // El documento subido y lo que costó leerlo.
            $table->string('file_path');
            $table->string('file_name');
            $table->string('mime_type', 50);
            $table->string('model', 50);
            $table->unsignedInteger('input_tokens');
            $table->unsignedInteger('output_tokens');
            $table->unsignedInteger('duration_ms');

            // Lo que devolvió el modelo, tal cual, y los campos que corrigió una persona.
            $table->json('extraction');
            $table->json('corrections')->nullable();

            // Los datos revisados. Los importes van en céntimos.
            $table->string('number', 40)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('operation_date')->nullable();
            $table->string('issuer_name')->nullable();
            $table->string('issuer_tax_id', 20)->nullable();
            $table->string('issuer_address')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_tax_id', 20)->nullable();
            $table->string('customer_address')->nullable();
            $table->bigInteger('tax_base')->nullable();
            $table->unsignedTinyInteger('vat_rate')->nullable();
            $table->bigInteger('vat_amount')->nullable();
            $table->bigInteger('total')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['issuer_tax_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
