<?php

use App\Services\Tenancy\CommercialCompanyBackfill;
use Illuminate\Database\Migrations\Migration;

/**
 * Rellena company_id comercial cuando el dueño es unívoco.
 * No revierte: no se puede distinguir el relleno de un valor anterior.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(CommercialCompanyBackfill::class)->run();
    }

    public function down(): void
    {
    }
};
