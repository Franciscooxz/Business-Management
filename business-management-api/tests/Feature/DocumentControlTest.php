<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\PucAccount;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Accounting\JournalEntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_are_independent_per_company_and_series(): void
    {
        [$companyA, $userA] = $this->company('901');
        [$companyB, $userB] = $this->company('902');

        $this->actingAs($userA);
        $first = $this->order($userA);
        $second = $this->order($userA);
        $this->assertSame('PO-00001', $first->order_number);
        $this->assertSame('PO-00002', $second->order_number);

        $this->actingAs($userB);
        $other = $this->order($userB);
        $this->assertSame('PO-00001', $other->order_number);

        $accountA = $this->account($companyA->id);
        $this->voucher($companyA->id, $userA->id, $accountA->id);
        $again = $this->voucher($companyA->id, $userA->id, $accountA->id);
        $this->assertSame(1, Voucher::withoutCompany()->where('company_id', $companyA->id)->orderBy('id')->value('consecutive'));
        $this->assertSame(2, $again->consecutive);
        $this->assertSame('VD-000002', $again->full_number);

        $accountB = $this->account($companyB->id, '110506');
        $foreign = $this->voucher($companyB->id, $userB->id, $accountB->id);
        $this->assertSame(1, $foreign->consecutive);
        $this->assertSame('VD-000001', $foreign->full_number);
    }

    public function test_repeating_a_sale_or_receipt_does_not_move_stock_again(): void
    {
        [$company, $user] = $this->company('903');
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        $user->givePermissionTo(Permission::findOrCreate('sales.cancel', 'web'));

        $this->actingAs($user);
        $product = Product::create([
            'name' => 'Cafe',
            'price' => 1000,
            'stock' => 5,
            'created_by' => $user->id,
        ]);

        $payload = [
            'customer_name' => 'Mostrador',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'price' => 1000],
            ],
            'subtotal' => 2000,
            'tax' => 0,
            'discount' => 0,
            'total' => 2000,
            'payment_method' => 'efectivo',
        ];

        $created = $this->postJson('/api/sales', $payload, ['Idempotency-Key' => 'venta-reintento-01'])
            ->assertCreated();
        $replay = $this->postJson('/api/sales', $payload, ['Idempotency-Key' => 'venta-reintento-01'])
            ->assertOk()
            ->assertJsonPath('idempotent', true);

        $this->assertSame($created->json('data.id'), $replay->json('data.id'));
        $this->assertSame('VT-000001', $created->json('data.number'));
        $this->assertSame(1, Sale::count());
        $this->assertSame(3, (int) $product->fresh()->stock);

        $item = $this->receiptItem($user, $product);
        $body = [
            'items' => [
                ['item_id' => $item->id, 'quantity_received' => 4],
            ],
        ];

        $this->postJson("/api/purchase-orders/{$item->purchase_order_id}/receive", $body, [
            'Idempotency-Key' => 'recepcion-reintento-01',
        ])->assertOk();

        $this->postJson("/api/purchase-orders/{$item->purchase_order_id}/receive", $body, [
            'Idempotency-Key' => 'recepcion-reintento-01',
        ])->assertOk()->assertJsonPath('idempotent', true);

        $this->assertSame(4, (int) $item->fresh()->quantity_received);
        $this->assertSame(7, (int) $product->fresh()->stock);
    }

    private function company(string $suffix): array
    {
        $company = Company::create([
            'name' => 'Empresa '.$suffix,
            'nit' => '800000'.$suffix,
            'razon_social' => 'Empresa '.$suffix,
        ]);
        $user = User::create([
            'name' => 'Usuario '.$suffix,
            'email' => $suffix.'@example.com',
            'password' => 'secret-secret',
            'company_id' => $company->id,
            'is_active' => true,
        ]);

        return [$company, $user];
    }

    private function order(User $user): PurchaseOrder
    {
        $supplier = Supplier::create([
            'name' => 'Proveedor '.$user->id.'-'.Supplier::count(),
            'created_by' => $user->id,
        ]);

        return PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'order_date' => '2026-11-27',
            'subtotal' => 1000,
            'tax' => 0,
            'total' => 1000,
            'status' => 'pending',
        ]);
    }

    private function account(int $companyId, string $code = '110505'): PucAccount
    {
        return PucAccount::withoutCompany()->create([
            'company_id' => $companyId,
            'code' => $code,
            'name' => 'Caja '.$code,
            'level' => 5,
            'type' => 'activo',
            'nature' => 'debito',
            'allows_entries' => true,
        ]);
    }

    private function voucher(int $companyId, int $userId, int $accountId): Voucher
    {
        return app(JournalEntryService::class)->create([
            'company_id' => $companyId,
            'created_by' => $userId,
            'voucher_type' => 'diario',
            'date' => '2026-11-27',
            'description' => 'Consecutivo',
            'lines' => [
                ['account_id' => $accountId, 'debit' => 100, 'credit' => 0, 'description' => 'Debe'],
                ['account_id' => $accountId, 'debit' => 0, 'credit' => 100, 'description' => 'Haber'],
            ],
        ]);
    }

    private function receiptItem(User $user, Product $product): PurchaseOrderItem
    {
        $order = $this->order($user);

        return PurchaseOrderItem::create([
            'purchase_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity_ordered' => 4,
            'quantity_received' => 0,
            'unit_cost' => 500,
            'subtotal' => 2000,
        ]);
    }
}
