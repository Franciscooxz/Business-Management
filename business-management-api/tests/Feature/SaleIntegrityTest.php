<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SaleIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_rejects_a_total_that_does_not_match_the_lines(): void
    {
        [$user, $product] = $this->sellerWithProduct(stock: 10, price: 1000);

        $this->actingAs($user)->postJson('/api/sales', $this->payload($product, [
            ['quantity' => 2, 'price' => 1000],
        ], [
            'subtotal' => 2000,
            'total' => 1,
        ]))->assertStatus(422)->assertJsonValidationErrors(['total']);

        $this->assertSame(0, Sale::count());
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_server_rejects_a_price_different_from_the_catalog(): void
    {
        [$user, $product] = $this->sellerWithProduct(stock: 10, price: 1000);

        $this->actingAs($user)->postJson('/api/sales', $this->payload($product, [
            ['quantity' => 1, 'price' => 1],
        ], [
            'subtotal' => 1,
            'total' => 1,
        ]))->assertStatus(422)->assertJsonValidationErrors(['items.0.price']);

        $this->assertSame(0, Sale::count());
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_duplicate_lines_are_grouped_before_checking_stock(): void
    {
        [$user, $product] = $this->sellerWithProduct(stock: 5, price: 1000);

        $this->actingAs($user)->postJson('/api/sales', $this->payload($product, [
            ['quantity' => 4, 'price' => 1000],
            ['quantity' => 4, 'price' => 1000],
        ], [
            'subtotal' => 8000,
            'total' => 8000,
        ]))->assertStatus(422)->assertJsonValidationErrors(['items']);

        $this->assertSame(0, Sale::count());
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_sale_stores_server_totals_and_decrements_stock_once(): void
    {
        [$user, $product] = $this->sellerWithProduct(stock: 10, price: '1000.00');

        $response = $this->actingAs($user)->postJson('/api/sales', $this->payload($product, [
            ['quantity' => 2, 'price' => 1000],
            ['quantity' => 1, 'price' => 1000],
        ], [
            'subtotal' => 3000,
            'discount' => 150,
            'total' => 2850,
        ]));

        $response->assertCreated();
        $sale = Sale::first();
        $this->assertSame('3000.00', (string) $sale->subtotal);
        $this->assertSame('0.00', (string) $sale->tax);
        $this->assertSame('150.00', (string) $sale->discount);
        $this->assertSame('2850.00', (string) $sale->total);
        $this->assertSame(2, $sale->items()->count());
        $this->assertSame(7, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'venta',
            'quantity' => -3,
        ]);
    }

    public function test_tax_and_discount_above_subtotal_are_rejected(): void
    {
        [$user, $product] = $this->sellerWithProduct(stock: 4, price: 1000);

        $this->actingAs($user)->postJson('/api/sales', $this->payload($product, [
            ['quantity' => 1, 'price' => 1000],
        ], [
            'subtotal' => 1000,
            'tax' => 190,
            'total' => 1190,
        ]))->assertStatus(422)->assertJsonValidationErrors(['tax']);

        $this->actingAs($user)->postJson('/api/sales', $this->payload($product, [
            ['quantity' => 1, 'price' => 1000],
        ], [
            'subtotal' => 1000,
            'discount' => 1001,
            'total' => 0,
        ]))->assertStatus(422)->assertJsonValidationErrors(['discount']);

        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_creating_a_cancelled_sale_does_not_change_stock(): void
    {
        [$user, $product] = $this->sellerWithProduct(stock: 4, price: 1000);

        $this->actingAs($user)->postJson('/api/sales', $this->payload($product, [
            ['quantity' => 1, 'price' => 1000],
        ], [
            'subtotal' => 1000,
            'total' => 1000,
            'status' => 'cancelada',
        ]))->assertStatus(422)->assertJsonValidationErrors(['status']);

        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_cancelling_twice_restocks_only_once(): void
    {
        [$user, $product] = $this->sellerWithProduct(stock: 4, price: 1000);
        $user->givePermissionTo(Permission::findOrCreate('sales.cancel', 'web'));

        $created = $this->actingAs($user)->postJson('/api/sales', $this->payload($product, [
            ['quantity' => 2, 'price' => 1000],
            ['quantity' => 1, 'price' => 1000],
        ], [
            'subtotal' => 3000,
            'total' => 3000,
        ]))->assertCreated();

        $saleId = $created->json('data.id');

        $this->actingAs($user)->postJson("/api/sales/{$saleId}/cancel")->assertOk();
        $this->assertSame(4, $product->fresh()->stock);

        $this->actingAs($user)
            ->postJson("/api/sales/{$saleId}/cancel")
            ->assertStatus(400)
            ->assertJsonPath('code', 'SALE_ALREADY_CANCELLED');

        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, $product->stockMovements()->where('type', 'devolucion_venta')->count());
    }

    private function sellerWithProduct(int $stock, string|int $price): array
    {
        $company = Company::create([
            'name' => 'Comercio',
            'nit' => (string) random_int(800000000, 899999999),
            'razon_social' => 'Comercio SAS',
        ]);

        $user = User::create([
            'name' => 'Cajero',
            'email' => 'cajero-'.$company->nit.'@example.com',
            'password' => 'secret-secret',
            'company_id' => $company->id,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        $product = Product::create([
            'name' => 'Arroz',
            'price' => $price,
            'stock' => $stock,
            'created_by' => $user->id,
        ]);

        return [$user, $product];
    }

    private function payload(Product $product, array $lines, array $overrides): array
    {
        return array_merge([
            'customer_name' => 'Mostrador',
            'items' => array_map(fn (array $line) => [
                'product_id' => $product->id,
                'quantity' => $line['quantity'],
                'price' => $line['price'],
            ], $lines),
            'tax' => 0,
            'discount' => 0,
            'payment_method' => 'efectivo',
        ], $overrides);
    }
}
