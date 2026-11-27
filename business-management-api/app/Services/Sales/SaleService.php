<?php

namespace App\Services\Sales;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Documents\DocumentNumber;
use App\Services\Idempotency\IdempotencyGuard;
use App\Services\Inventory\KardexService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registra una venta con importes del servidor y stock bloqueado.
 *
 * Precio autorizado: el precio vigente del producto, escala 2.
 * El descuento es un importe de cabecera entre 0 y el subtotal.
 * El impuesto autorizado es 0 hasta que el producto tenga tarifa.
 * Total = subtotal - descuento + impuesto.
 *
 * MySQL y PostgreSQL bloquean las filas de producto (y la venta al cancelar).
 * SQLite no aplica ese bloqueo; la prueba de competencia real queda para ese motor.
 */
class SaleService
{
    public function __construct(
        private KardexService $kardex,
        private DocumentNumber $numbers,
        private IdempotencyGuard $idempotency,
    ) {}

    public function place(array $data, User $user, ?string $idempotencyKey = null): array
    {
        return DB::transaction(function () use ($data, $user, $idempotencyKey) {
            $companyId = (int) $user->company_id;
            $replay = $this->idempotency->claim($companyId, 'sale', $idempotencyKey);
            if ($replay instanceof Sale) {
                return [
                    'sale' => $replay->load(['customer', 'user', 'items.product']),
                    'replayed' => true,
                ];
            }

            $quantities = $this->quantitiesByProduct($data['items']);
            $products = $this->lockProducts(array_keys($quantities));
            $quote = $this->quote($data, $products);

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $available = (int) ($product?->stock ?? 0);
                if (! $product || $available < $quantity) {
                    $name = $product?->name ?? 'producto';
                    throw ValidationException::withMessages([
                        'items' => "Stock insuficiente para «{$name}». Disponible: {$available}.",
                    ]);
                }
            }

            $sale = Sale::create([
                'number' => $this->numbers->format($companyId, 'sale', 'VT-'),
                'company_id' => $user->company_id,
                'customer_id' => $data['customer_id'] ?? null,
                'third_party_id' => $data['third_party_id'] ?? null,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'user_id' => $user->id,
                'subtotal' => $quote['subtotal'],
                'tax' => $quote['tax'],
                'discount' => $quote['discount'],
                'total' => $quote['total'],
                'payment_method' => $data['payment_method'],
                'status' => $data['status'] ?? 'completada',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($quote['lines'] as $line) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'quantity' => $line['quantity'],
                    'price' => $line['price'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            foreach ($quantities as $productId => $quantity) {
                $this->move($productId, $user->id, 'venta', $quantity, $sale->id, "Venta #{$sale->id}");
            }

            $this->idempotency->complete($companyId, 'sale', $idempotencyKey, $sale);

            return [
                'sale' => $sale->load('items'),
                'replayed' => false,
            ];
        }, 3);
    }

    public function cancel(int $saleId, User $user): Sale
    {
        return DB::transaction(function () use ($saleId, $user) {
            $sale = $this->forUpdate(Sale::query()->whereKey($saleId))->firstOrFail();

            if ($sale->status === 'cancelada') {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'La venta ya estaba cancelada.',
                    'code' => 'SALE_ALREADY_CANCELLED',
                ], 400));
            }

            $sale->load('items');
            $quantities = [];
            foreach ($sale->items as $item) {
                $quantities[$item->product_id] = ($quantities[$item->product_id] ?? 0) + (int) $item->quantity;
            }
            ksort($quantities);

            $products = $this->lockProducts(array_keys($quantities));

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'No se puede cancelar: un producto de la venta ya no está disponible.',
                    ]);
                }

                $unitCost = StockMovement::query()
                    ->where('product_id', $productId)
                    ->where('source_type', Sale::class)
                    ->where('source_id', $sale->id)
                    ->where('type', 'venta')
                    ->value('unit_cost');

                $this->move(
                    $productId,
                    $user->id,
                    'devolucion_venta',
                    $quantity,
                    $sale->id,
                    "Cancelación de venta #{$sale->id}",
                    $unitCost
                );
            }

            $sale->update(['status' => 'cancelada']);

            return $sale->fresh(['customer', 'user', 'items.product']);
        }, 3);
    }

    private function quote(array $data, $products): array
    {
        $lines = [];
        $subtotal = Money::zero();
        $errors = [];

        foreach ($data['items'] as $index => $item) {
            $product = $products->get((int) $item['product_id']);
            if (! $product) {
                $errors["items.$index.product_id"] = 'El producto no pertenece a la empresa.';
                continue;
            }

            $catalog = Money::of($product->price);
            if (! Money::equals($item['price'], $catalog)) {
                $errors["items.$index.price"] = "El precio de «{$product->name}» no está autorizado. Precio vigente: {$catalog}.";
                continue;
            }

            $lineSubtotal = Money::mul($catalog, (string) (int) $item['quantity']);
            $subtotal = Money::add($subtotal, $lineSubtotal);
            $lines[] = [
                'product' => $product,
                'quantity' => (int) $item['quantity'],
                'price' => $catalog,
                'subtotal' => $lineSubtotal,
            ];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $tax = Money::of($data['tax'] ?? null);
        if (! Money::equals($tax, Money::zero())) {
            $errors['tax'] = 'El impuesto autorizado es 0.00 hasta definir la tarifa del producto.';
        }

        $discount = Money::of($data['discount'] ?? null);
        if (Money::cmp($discount, Money::zero()) < 0 || Money::cmp($discount, $subtotal) > 0) {
            $errors['discount'] = 'El descuento debe estar entre 0 y el subtotal.';
        }

        $total = Money::sub(Money::add($subtotal, Money::zero()), $discount);

        if (! Money::equals($data['subtotal'] ?? null, $subtotal)) {
            $errors['subtotal'] = "El subtotal no coincide con el cálculo del servidor ({$subtotal}).";
        }

        if (! Money::equals($data['total'] ?? null, $total)) {
            $errors['total'] = "El total no coincide con el cálculo del servidor ({$total}).";
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'tax' => Money::zero(),
            'discount' => $discount,
            'total' => $total,
        ];
    }

    private function move(
        int $productId,
        int $userId,
        string $type,
        int $quantity,
        int $saleId,
        string $reason,
        mixed $unitCost = null,
    ): void {
        try {
            $this->kardex->registerMovement([
                'product_id' => $productId,
                'user_id' => $userId,
                'type' => $type,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'reason' => $reason,
                'reference' => "Venta #{$saleId}",
                'source_type' => Sale::class,
                'source_id' => $saleId,
            ]);
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'items' => $exception->getMessage(),
            ]);
        }
    }

    private function quantitiesByProduct(array $items): array
    {
        $quantities = [];
        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $quantities[$productId] = ($quantities[$productId] ?? 0) + (int) $item['quantity'];
        }
        ksort($quantities);

        return $quantities;
    }

    private function lockProducts(array $productIds)
    {
        $ids = array_map('intval', $productIds);
        sort($ids);

        if ($ids === []) {
            return collect();
        }

        return $this->forUpdate(
            Product::query()->whereIn('id', $ids)->orderBy('id')
        )->get()->keyBy('id');
    }

    private function forUpdate(Builder $query): Builder
    {
        $driver = $query->getModel()->getConnection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            $query->lockForUpdate();
        }

        return $query;
    }
}
