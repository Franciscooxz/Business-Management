<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\PucAccount;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\ThirdParty;
use App\Models\User;
use App\Services\Accounting\JournalEntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use RuntimeException;
use Tests\TestCase;

class CompanyReferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_writes_reject_references_from_another_company(): void
    {
        [$companyA, $userA] = $this->companyWithUser('Empresa A', '901111111');
        [$companyB, $userB] = $this->companyWithUser('Empresa B', '902222222');

        $this->actingAs($userA);
        $accountA = $this->account($companyA->id, '110505', 'Caja A');
        $thirdA = $this->thirdParty($companyA->id, '111');
        $productA = Product::create([
            'name' => 'Producto A',
            'price' => 1000,
            'stock' => 8,
            'created_by' => $userA->id,
        ]);
        Customer::create(['name' => 'Cliente A', 'created_by' => $userA->id]);

        $this->actingAs($userB);
        $accountB = $this->account($companyB->id, '110505', 'Caja B');
        $thirdB = $this->thirdParty($companyB->id, '222');
        $categoryB = \App\Models\Category::create(['name' => 'Categoria B', 'is_active' => true]);
        $productB = Product::create([
            'name' => 'Producto B',
            'price' => 2000,
            'stock' => 8,
            'created_by' => $userB->id,
        ]);
        $customerB = Customer::create(['name' => 'Cliente B', 'created_by' => $userB->id]);

        $this->actingAs($userA);

        $this->postJson('/api/accounting/vouchers', [
            'voucher_type' => 'diario',
            'date' => '2026-11-27',
            'description' => 'Intento de cruce',
            'third_party_id' => $thirdB->id,
            'lines' => [
                ['account_id' => $accountB->id, 'debit' => 100, 'credit' => 0, 'third_party_id' => $thirdB->id],
                ['account_id' => $accountA->id, 'debit' => 0, 'credit' => 100],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors([
            'third_party_id',
            'lines.0.account_id',
            'lines.0.third_party_id',
        ]);

        $this->assertDatabaseMissing('voucher_lines', ['account_id' => $accountB->id]);

        $this->postJson('/api/accounting/vouchers', [
            'voucher_type' => 'diario',
            'date' => '2026-11-27',
            'description' => 'Comprobante propio',
            'third_party_id' => $thirdA->id,
            'lines' => [
                ['account_id' => $accountA->id, 'debit' => 100, 'credit' => 0, 'third_party_id' => $thirdA->id],
                ['account_id' => $accountA->id, 'debit' => 0, 'credit' => 100],
            ],
        ])->assertCreated();

        $this->postJson('/api/sales', [
            'customer_id' => $customerB->id,
            'items' => [
                ['product_id' => $productB->id, 'quantity' => 1, 'price' => 2000],
            ],
            'subtotal' => 2000,
            'total' => 2000,
            'payment_method' => 'efectivo',
        ])->assertStatus(422)->assertJsonValidationErrors([
            'customer_id',
            'items.0.product_id',
        ]);

        $this->postJson('/api/sales', [
            'customer_name' => 'Mostrador',
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 1, 'price' => 1000],
            ],
            'subtotal' => 1000,
            'total' => 1000,
            'payment_method' => 'efectivo',
        ])->assertCreated();

        $this->postJson('/api/products', [
            'name' => 'Con categoria ajena',
            'category_id' => $categoryB->id,
            'price' => 10,
            'stock' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors(['category_id']);

        $this->postJson('/api/treasury/bank-accounts', [
            'name' => 'Caja',
            'type' => 'caja_menor',
            'puc_account_id' => $accountB->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['puc_account_id']);

        $this->postJson('/api/treasury/accounts-payable', [
            'third_party_id' => $thirdB->id,
            'issue_date' => '2026-11-01',
            'due_date' => '2026-11-30',
            'total_amount' => 50,
        ])->assertStatus(422)->assertJsonValidationErrors(['third_party_id']);

        $this->actingAs($userA);
        $supplier = Supplier::create(['name' => 'Proveedor A', 'created_by' => $userA->id]);
        $orderA = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'user_id' => $userA->id,
            'order_date' => '2026-11-27',
            'subtotal' => 10,
            'total' => 10,
        ]);
        $itemA = PurchaseOrderItem::create([
            'purchase_order_id' => $orderA->id,
            'product_id' => $productA->id,
            'quantity_ordered' => 1,
            'unit_cost' => 10,
            'subtotal' => 10,
        ]);
        $orderB = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'user_id' => $userA->id,
            'order_date' => '2026-11-27',
            'subtotal' => 10,
            'total' => 10,
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $orderB->id,
            'product_id' => $productA->id,
            'quantity_ordered' => 1,
            'unit_cost' => 10,
            'subtotal' => 10,
        ]);

        $this->postJson('/api/purchase-orders/'.$orderB->id.'/receive', [
            'items' => [
                ['item_id' => $itemA->id, 'quantity_received' => 1],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.item_id']);
    }

    public function test_journal_service_refuses_a_foreign_account_before_inserting(): void
    {
        [$companyA, $userA] = $this->companyWithUser('Empresa A', '903333333');
        [$companyB] = $this->companyWithUser('Empresa B', '904444444');
        $accountA = $this->account($companyA->id, '110505', 'Caja A');
        $accountB = $this->account($companyB->id, '110505', 'Caja B');

        $this->expectException(RuntimeException::class);

        app(JournalEntryService::class)->create([
            'company_id' => $companyA->id,
            'voucher_type' => 'diario',
            'date' => '2026-11-27',
            'description' => 'Cruce interno',
            'created_by' => $userA->id,
            'lines' => [
                ['account_id' => $accountB->id, 'debit' => 10, 'credit' => 0],
                ['account_id' => $accountA->id, 'debit' => 0, 'credit' => 10],
            ],
        ]);
    }

    private function companyWithUser(string $name, string $nit): array
    {
        $company = Company::create([
            'name' => $name,
            'nit' => $nit,
            'razon_social' => $name,
        ]);

        $user = User::create([
            'name' => 'Usuario '.$name,
            'email' => strtolower(str_replace(' ', '-', $name)).'-'.$nit.'@example.com',
            'password' => 'secret-secret',
            'company_id' => $company->id,
        ]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return [$company, $user];
    }

    private function account(int $companyId, string $code, string $name): PucAccount
    {
        return PucAccount::withoutCompany()->create([
            'company_id' => $companyId,
            'code' => $code,
            'name' => $name,
            'level' => 5,
            'type' => 'activo',
            'nature' => 'debito',
            'allows_entries' => true,
        ]);
    }

    private function thirdParty(int $companyId, string $document): ThirdParty
    {
        return ThirdParty::withoutCompany()->create([
            'company_id' => $companyId,
            'document_type' => 'CC',
            'document_number' => $document,
            'razon_social' => 'Tercero '.$document,
        ]);
    }
};
