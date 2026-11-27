<?php

namespace App\Services;

use App\Models\StockMovement;
use App\Services\Inventory\KardexService;

class StockService
{
    /**
     * Escribe existencias, costo y saldo por el Kardex.
     * No hay que mover el stock antes: este método ya lo hace.
     */
    public function registerMovement(
        int $productId,
        int $userId,
        string $type,
        int $quantity,
        ?string $reason = null
    ): StockMovement {
        return app(KardexService::class)->registerMovement([
            'product_id' => $productId,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => $quantity,
            'reason' => $reason,
        ]);
    }

    public function registerMovementAndUpdateStock(
        int $productId,
        int $userId,
        string $type,
        int $quantity,
        ?string $reason = null
    ): StockMovement {
        return $this->registerMovement($productId, $userId, $type, $quantity, $reason);
    }

    /**
     * Obtener historial de un producto
     */
    public function getProductHistory(int $productId, int $limit = 50)
    {
        return StockMovement::where('product_id', $productId)
            ->with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
}
