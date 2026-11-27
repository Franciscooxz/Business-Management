<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\Tenancy\CommercialCompanyBackfill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompanyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_company_cannot_read_or_change_another_companys_records(): void
    {
        [$companyA, $userA] = $this->companyWithUser('Empresa A', '900111111');
        [$companyB, $userB] = $this->companyWithUser('Empresa B', '900222222');

        $this->actingAs($userA);
        $productA = Product::create([
            'name' => 'Producto A',
            'price' => 1000,
            'stock' => 4,
            'created_by' => $userA->id,
        ]);
        $customerA = Customer::create([
            'name' => 'Cliente A',
            'created_by' => $userA->id,
        ]);
        $saleA = Sale::create([
            'user_id' => $userA->id,
            'customer_name' => 'Cliente A',
            'subtotal' => 1000,
            'tax' => 0,
            'discount' => 0,
            'total' => 1000,
            'payment_method' => 'efectivo',
            'status' => 'completada',
        ]);

        $this->actingAs($userB);
        $productB = Product::create([
            'name' => 'Producto B',
            'price' => 2000,
            'stock' => 2,
            'created_by' => $userB->id,
        ]);
        Customer::create([
            'name' => 'Cliente B',
            'created_by' => $userB->id,
        ]);
        $saleB = Sale::create([
            'user_id' => $userB->id,
            'customer_name' => 'Cliente B',
            'subtotal' => 2000,
            'tax' => 0,
            'discount' => 0,
            'total' => 2000,
            'payment_method' => 'efectivo',
            'status' => 'completada',
        ]);

        $this->actingAs($userA);

        $products = $this->getJson('/api/products')->assertOk()->json('data');
        $productIds = collect($products)->pluck('id');
        $this->assertTrue($productIds->contains($productA->id));
        $this->assertFalse($productIds->contains($productB->id));

        $customers = $this->getJson('/api/customers')->assertOk()->json('data');
        $this->assertSame(['Cliente A'], collect($customers)->pluck('name')->all());

        $this->getJson('/api/sales/'.$saleB->id)->assertNotFound();
        $this->getJson('/api/sales/'.$saleA->id)->assertOk();

        $this->putJson('/api/products/'.$productB->id, ['name' => 'Tomado'])->assertNotFound();
        $this->deleteJson('/api/products/'.$productB->id)->assertNotFound();

        $this->assertSame('Producto B', Product::withoutCompany()->find($productB->id)->name);
        $this->assertDatabaseHas('products', ['id' => $productB->id, 'company_id' => $companyB->id]);
        $this->assertSame($companyA->id, (int) $productA->fresh()->company_id);
    }

    public function test_company_header_and_missing_company_are_rejected(): void
    {
        [$companyA, $userA] = $this->companyWithUser('Empresa A', '900333333');
        [$companyB] = $this->companyWithUser('Empresa B', '900444444');

        $this->actingAs($userA)
            ->getJson('/api/products', ['X-Company-Id' => (string) $companyB->id])
            ->assertForbidden()
            ->assertJsonPath('code', 'COMPANY_MISMATCH');

        $orphan = User::create([
            'name' => 'Sin empresa',
            'email' => 'sin-empresa@example.com',
            'password' => 'secret-secret',
        ]);

        $this->actingAs($orphan)
            ->getJson('/api/products')
            ->assertForbidden()
            ->assertJsonPath('code', 'NO_COMPANY');
    }

    public function test_backfill_assigns_company_only_when_the_owner_is_unambiguous(): void
    {
        [$companyA, $userA] = $this->companyWithUser('Empresa A', '900555555');
        [$companyB, $userB] = $this->companyWithUser('Empresa B', '900666666');
        $orphan = User::create([
            'name' => 'Sin empresa',
            'email' => 'huerfano@example.com',
            'password' => 'secret-secret',
        ]);

        $ownedCategory = DB::table('categories')->insertGetId([
            'name' => 'Solo A',
            'slug' => 'solo-a',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $mixedCategory = DB::table('categories')->insertGetId([
            'name' => 'Mixta',
            'slug' => 'mixta',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ownedProduct = $this->insertProduct('Historico A', $userA->id, $ownedCategory);
        $mixedProductA = $this->insertProduct('Mixto A', $userA->id, $mixedCategory);
        $mixedProductB = $this->insertProduct('Mixto B', $userB->id, $mixedCategory);
        $orphanProduct = $this->insertProduct('Sin dueno', $orphan->id, null);

        $saleId = DB::table('sales')->insertGetId([
            'user_id' => $userA->id,
            'customer_name' => 'Historico',
            'subtotal' => 10,
            'tax' => 0,
            'discount' => 0,
            'total' => 10,
            'payment_method' => 'efectivo',
            'status' => 'completada',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $itemId = DB::table('sale_items')->insertGetId([
            'sale_id' => $saleId,
            'product_id' => $ownedProduct,
            'product_name' => 'Historico A',
            'quantity' => 1,
            'price' => 10,
            'subtotal' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(CommercialCompanyBackfill::class)->run();

        $this->assertSame($companyA->id, (int) DB::table('products')->where('id', $ownedProduct)->value('company_id'));
        $this->assertSame($companyA->id, (int) DB::table('products')->where('id', $mixedProductA)->value('company_id'));
        $this->assertSame($companyB->id, (int) DB::table('products')->where('id', $mixedProductB)->value('company_id'));
        $this->assertNull(DB::table('products')->where('id', $orphanProduct)->value('company_id'));

        $this->assertSame($companyA->id, (int) DB::table('categories')->where('id', $ownedCategory)->value('company_id'));
        $this->assertNull(DB::table('categories')->where('id', $mixedCategory)->value('company_id'));
        $this->assertSame($companyA->id, (int) DB::table('sales')->where('id', $saleId)->value('company_id'));
        $this->assertSame($companyA->id, (int) DB::table('sale_items')->where('id', $itemId)->value('company_id'));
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
            'email' => strtolower(str_replace(' ', '-', $name)).'@example.com',
            'password' => 'secret-secret',
            'company_id' => $company->id,
        ]);

        return [$company, $user];
    }

    private function insertProduct(string $name, int $userId, ?int $categoryId): int
    {
        return DB::table('products')->insertGetId([
            'name' => $name,
            'price' => 10,
            'stock' => 1,
            'category_id' => $categoryId,
            'created_by' => $userId,
            'company_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

};
