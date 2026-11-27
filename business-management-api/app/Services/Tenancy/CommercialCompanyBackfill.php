<?php

namespace App\Services\Tenancy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Asigna company_id solo cuando el dueño es unívoco.
 *
 * Si el usuario no tiene empresa, o una categoría mezcla empresas, el
 * registro queda vacío y no aparece en las consultas de una empresa.
 */
class CommercialCompanyBackfill
{
    public function run(): void
    {
        $this->copyCompanyFromUsers('products', 'created_by');
        $this->copyCompanyFromUsers('customers', 'created_by');
        $this->copyCompanyFromUsers('suppliers', 'created_by');
        $this->copyCompanyFromUsers('sales', 'user_id');
        $this->copyCompanyFromUsers('purchase_orders', 'user_id');
        $this->copyCompanyFromUsers('stock_movements', 'user_id');

        $this->copyCompanyFromParent('sale_items', 'sale_id', 'sales');
        $this->copyCompanyFromParent('purchase_order_items', 'purchase_order_id', 'purchase_orders');

        $this->backfillCategoriesFromProducts();
    }

    private function copyCompanyFromUsers(string $table, string $userColumn): void
    {
        if (! $this->canCopy($table, $userColumn)) {
            return;
        }

        DB::table($table)
            ->whereNull('company_id')
            ->whereNotNull($userColumn)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($table, $userColumn) {
                foreach ($rows as $row) {
                    $companyId = DB::table('users')->where('id', $row->{$userColumn})->value('company_id');
                    if ($companyId) {
                        DB::table($table)->where('id', $row->id)->update(['company_id' => $companyId]);
                    }
                }
            });
    }

    private function copyCompanyFromParent(string $table, string $parentColumn, string $parentTable): void
    {
        if (! $this->canCopy($table, $parentColumn) || ! Schema::hasTable($parentTable)) {
            return;
        }

        DB::table($table)
            ->whereNull('company_id')
            ->whereNotNull($parentColumn)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($table, $parentColumn, $parentTable) {
                foreach ($rows as $row) {
                    $companyId = DB::table($parentTable)->where('id', $row->{$parentColumn})->value('company_id');
                    if ($companyId) {
                        DB::table($table)->where('id', $row->id)->update(['company_id' => $companyId]);
                    }
                }
            });
    }

    private function backfillCategoriesFromProducts(): void
    {
        if (! Schema::hasTable('categories') || ! Schema::hasColumn('categories', 'company_id') || ! Schema::hasTable('products')) {
            return;
        }

        DB::table('categories')
            ->whereNull('company_id')
            ->orderBy('id')
            ->chunkById(200, function ($categories) {
                foreach ($categories as $category) {
                    $companyIds = DB::table('products')
                        ->where('category_id', $category->id)
                        ->pluck('company_id');

                    if ($companyIds->isEmpty() || $companyIds->contains(null)) {
                        continue;
                    }

                    $unique = $companyIds->unique()->values();
                    if ($unique->count() === 1) {
                        DB::table('categories')->where('id', $category->id)->update([
                            'company_id' => $unique->first(),
                        ]);
                    }
                }
            });
    }

    private function canCopy(string $table, string $column): bool
    {
        return Schema::hasTable($table)
            && Schema::hasColumn($table, 'company_id')
            && Schema::hasColumn($table, $column);
    }
}
