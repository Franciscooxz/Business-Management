<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePurchaseOrderRequest;
use App\Rules\CompanyRules;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Services\Idempotency\IdempotencyGuard;
use App\Services\Inventory\KardexService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function __construct(
        private KardexService $kardex,
        private IdempotencyGuard $idempotency,
    ) {}

    /**
     * Listar órdenes de compra
     */
    public function index(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'user', 'currency', 'items.product']);

        // Filtro por proveedor
        if ($request->has('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Filtro por estado
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filtro por fechas
        if ($request->has('date_from')) {
            $query->whereDate('order_date', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('order_date', '<=', $request->date_to);
        }

        // Ordenar
        $query->orderBy('order_date', 'desc');

        $perPage = $request->get('per_page', 15);
        $orders = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'from' => $orders->firstItem(),
                'to' => $orders->lastItem(),
            ],
        ]);
    }

    /**
     * Crear orden de compra
     */
    public function store(StorePurchaseOrderRequest $request)
    {
        return DB::transaction(function () use ($request) {
            // Crear orden
            $order = PurchaseOrder::create([
                'supplier_id' => $request->supplier_id,
                'user_id' => auth()->id(),
                'currency_id' => $request->currency_id,
                'order_date' => $request->order_date,
                'expected_delivery_date' => $request->expected_delivery_date,
                'subtotal' => $request->subtotal,
                'tax' => $request->tax ?? 0,
                'shipping' => $request->shipping ?? 0,
                'total' => $request->total,
                'status' => 'pending',
                'notes' => $request->notes,
            ]);

            // Crear items
            foreach ($request->items as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity_ordered' => $item['quantity_ordered'],
                    'quantity_received' => 0,
                    'unit_cost' => $item['unit_cost'],
                    'subtotal' => $item['quantity_ordered'] * $item['unit_cost'],
                ]);
            }

            $order->load(['supplier', 'user', 'currency', 'items.product']);

            return response()->json([
                'success' => true,
                'message' => 'Purchase order created successfully',
                'data' => $order,
            ], 201);
        });
    }

    /**
     * Mostrar orden de compra
     */
    public function show(string $id)
    {
        $order = PurchaseOrder::with(['supplier', 'user', 'currency', 'items.product'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * Recibir mercancía (total o parcial)
     */
    public function receive(Request $request, string $id)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.item_id' => ['required', CompanyRules::exists('purchase_order_items')->where('purchase_order_id', $id)],
            'items.*.quantity_received' => 'required|integer|min:1',
            'received_date' => 'nullable|date',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $orderQuery = PurchaseOrder::query()->whereKey($id);
            $driver = $orderQuery->getModel()->getConnection()->getDriverName();
            if (in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
                $orderQuery->lockForUpdate();
            }
            $order = $orderQuery->firstOrFail();

            if ($order->status === 'cancelled') {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => 'Cannot receive cancelled purchase order',
                ], 400));
            }

            $idempotencyKey = IdempotencyGuard::keyFrom($request);
            $replay = $this->idempotency->claim(
                (int) $order->company_id,
                'purchase_receive',
                $idempotencyKey,
                (int) $order->id,
            );
            if ($replay) {
                $replay->load(['supplier', 'user', 'currency', 'items.product']);

                return response()->json([
                    'success' => true,
                    'idempotent' => true,
                    'message' => 'Esta recepción ya se había registrado.',
                    'data' => $replay,
                ]);
            }

            $lines = [];
            foreach ($request->items as $itemData) {
                $item = PurchaseOrderItem::query()
                    ->where('purchase_order_id', $order->id)
                    ->findOrFail($itemData['item_id']);

                $newReceived = (int) $item->quantity_received + (int) $itemData['quantity_received'];
                if ($newReceived > (int) $item->quantity_ordered) {
                    $item->loadMissing('product');
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => "Cannot receive more than ordered for product: {$item->product->name}",
                    ], 400));
                }

                $lines[] = [
                    'item' => $item,
                    'quantity' => (int) $itemData['quantity_received'],
                    'product_id' => (int) $item->product_id,
                ];
            }

            usort($lines, fn (array $left, array $right) => $left['product_id'] <=> $right['product_id']);

            foreach ($lines as $line) {
                $item = $line['item'];
                $item->update([
                    'quantity_received' => (int) $item->quantity_received + $line['quantity'],
                ]);

                $this->kardex->registerMovement([
                    'product_id' => $line['product_id'],
                    'user_id' => auth()->id(),
                    'type' => 'compra',
                    'quantity' => $line['quantity'],
                    'unit_cost' => $item->unit_cost,
                    'reason' => "Recepción de orden de compra #{$order->order_number}",
                    'reference' => $order->order_number,
                    'source_type' => PurchaseOrder::class,
                    'source_id' => $order->id,
                ]);
            }

            // Actualizar estado de la orden
            $order->refresh();
            if ($order->isFullyReceived()) {
                $order->update([
                    'status' => 'received',
                    'received_date' => $request->received_date ?? now(),
                ]);
            } else {
                $order->update(['status' => 'partial']);
            }

            $order->load(['supplier', 'user', 'currency', 'items.product']);
            $this->idempotency->complete((int) $order->company_id, 'purchase_receive', $idempotencyKey, $order);

            return response()->json([
                'success' => true,
                'message' => 'Purchase order received successfully',
                'data' => $order,
            ]);
        });
    }

    /**
     * Cancelar orden de compra
     */
    public function cancel(string $id)
    {
        $order = PurchaseOrder::findOrFail($id);

        if ($order->status === 'received') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel received purchase order',
            ], 400);
        }

        $order->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Purchase order cancelled successfully',
            'data' => $order,
        ]);
    }

    /**
     * Eliminar orden de compra
     */
    public function destroy(string $id)
    {
        $order = PurchaseOrder::findOrFail($id);

        if ($order->status === 'received' || $order->status === 'partial') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete received or partial purchase orders',
            ], 400);
        }

        $order->delete();

        return response()->json([
            'success' => true,
            'message' => 'Purchase order deleted successfully',
        ]);
    }
}