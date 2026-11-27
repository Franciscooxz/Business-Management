<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('series', 80);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'series']);
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('operation', 40);
            $table->string('idempotency_key', 80);
            $table->string('resource_type', 80)->nullable();
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'operation', 'idempotency_key'], 'idempotency_keys_company_operation_key');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('number', 30)->nullable()->after('id');
            $table->unique(['company_id', 'number']);
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropUnique(['order_number']);
            $table->unique(['company_id', 'order_number']);
        });

        Schema::table('electronic_invoices', function (Blueprint $table) {
            $table->unique(['resolution_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::table('electronic_invoices', function (Blueprint $table) {
            $table->dropUnique(['resolution_id', 'number']);
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'order_number']);
            $table->unique('order_number');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'number']);
            $table->dropColumn('number');
        });

        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('document_sequences');
    }
};
