<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InventoryKardexTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_sale_and_return_keep_stock_and_value_together(): void
    {
        [$user, $product] = $this->merchant();
        $item = $this->purchaseItem($user, $product, ordered: 10, unitCost: 5000);

        $this->actingAs($user)->postJson("/api/purchase-orders/{$item->purchase_order_id}/receive", [
            'items' => [
                ['item_id' => $item->id, 'quantity_received' => 10],
            ],
        ])->assertOk();

        $product->refresh();
        $this->assertSame(10, (int) $product->stock);
        $this->assertSame('5000.0000', (string) $product->avg_cost);
        $this->assertMovement('compra', 10, '5000.0000', '10.0000', '50000.0000');

        $this->actingAs($user)->postJson('/api/sales', [
            'customer_name' => 'Mostrador',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4, 'price' => 8000],
            ],
            'subtotal' => 32000,
            'tax' => 0,
            'discount' => 0,
            'total' => 32000,
            'payment_method' => 'efectivo',
        ])->assertCreated();

        $product->refresh();
        $this->assertSame(6, (int) $product->stock);
        $this->assertSame('5000.0000', (string) $product->avg_cost);
        $this->assertMovement('venta', -4, '5000.0000', '6.0000', '30000.0000');

        $saleId = \App\Models\Sale::query()->value('id');
        $this->actingAs($user)->postJson("/api/sales/{$saleId}/cancel")->assertOk();

        $product->refresh();
        $this->assertSame(10, (int) $product->stock);
        $this->assertSame('5000.0000', (string) $product->avg_cost);
        $this->assertMovement('devolucion_venta', 4, '5000.0000', '10.0000', '50000.0000');

        $second = $this->purchaseItem($user, $product, ordered: 10, unitCost: 7000);
        $this->actingAs($user)->postJson("/api/purchase-orders/{$second->purchase_order_id}/receive", [
            'items' => [
                ['item_id' => $second->id, 'quantity_received' => 10],
            ],
        ])->assertOk();

        $product->refresh();
        $this->assertSame(20, (int) $product->stock);
        $this->assertSame('6000.0000', (string) $product->avg_cost);
        $this->assertSame('120000.0000', (string) StockMovement::query()->where('type', 'compra')->orderByDesc('id')->value('balance_value'));
    }

    public function test_opening_stock_and_manual_edit_move_inventory_once(): void
    {
        [$user] = $this->merchant();

        $created = $this->actingAs($user)->postJson('/api/products', [
            'name' => 'Azucar',
            'price' => 2500,
            'stock' => 3,
        ])->assertCreated();

        $productId = $created->json('data.id');
        $product = Product::findOrFail($productId);
        $this->assertSame(3, (int) $product->stock);
        $this->assertSame(1, StockMovement::query()->where('product_id', $productId)->where('type', 'inicial')->count());

        $this->actingAs($user)->putJson("/api/products/{$productId}", [
            'stock' => 5,
        ])->assertOk();

        $product->refresh();
        $this->assertSame(5, (int) $product->stock);
        $this->assertSame(2, (int) StockMovement::query()->where('product_id', $productId)->where('type', 'ajuste')->value('quantity'));
    }

    public function test_receiving_more_than_ordered_does_not_change_stock(): void
    {
        [$user, $product] = $this->merchant();
        $item = $this->purchaseItem($user, $product, ordered: 2, unitCost: 1000);

        $this->actingAs($user)->postJson("/api/purchase-orders/{$item->purchase_order_id}/receive", [
            'items' => [
                ['item_id' => $item->id, 'quantity_received' => 3],
            ],
        ])->assertStatus(400);

        $this->assertSame(0, (int) $product->fresh()->stock);
        $this->assertSame(0, StockMovement::query()->count());
        $this->assertSame(0, (int) $item->fresh()->quantity_received);
    }

    private function assertMovement(string $type, int $quantity, string $unitCost, string $balanceQty, string $balanceValue): void
    {
        $movement = StockMovement::query()->where('type', $type)->orderByDesc('id')->first();
        $this->assertNotNull($movement);
        $this->assertSame($quantity, (int) $movement->quantity);
        $this->assertSame($unitCost, (string) $movement->unit_cost);
        $this->assertSame($balanceQty, (string) $movement->balance_qty);
        $this->assertSame($balanceValue, (string) $movement->balance_value);
        $this->assertSame((int) $movement->balance_qty, (int) $movement->new_stock);
    }

    private function merchant(): array
    {
        $company = Company::create([
            'name' => 'Bodega',
            'nit' => (string) random_int(800000000, 899999999),
            'razon_social' => 'Bodega SAS',
        ]);

        $user = User::create([
            'name' => 'Bodeguero',
            'email' => 'bodega-'.$company->nit.'@example.com',
            'password' => 'secret-secret',
            'company_id' => $company->id,
            'is_active' => true,
        ]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        $user->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('sales.cancel', 'web'));

        $this->actingAs($user);
        $product = Product::create([
            'name' => 'Arroz',
            'price' => 8000,
            'stock' => 0,
            'avg_cost' => 0,
            'created_by' => $user->id,
        ]);

        return [$user, $product];
    }

    private function purchaseItem(User $user, Product $product, int $ordered, string|int $unitCost): PurchaseOrderItem
    {
        $supplier = Supplier::create([
            'name' => 'Proveedor',
            'created_by' => $user->id,
        ]);

        $order = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'order_date' => '2026-11-27',
            'subtotal' => $ordered * (float) $unitCost,
            'tax' => 0,
            'total' => $ordered * (float) $unitCost,
            'status' => 'pending',
        ]);

        return PurchaseOrderItem::create([
            'purchase_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity_ordered' => $ordered,
            'quantity_received' => 0,
            'unit_cost' => $unitCost,
            'subtotal' => $ordered * (float) $unitCost,
        ]);
    }
}
