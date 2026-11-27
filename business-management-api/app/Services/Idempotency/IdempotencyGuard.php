<?php

namespace App\Services\Idempotency;

use App\Models\IdempotencyKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Una clave repetida devuelve el recurso ya creado y no vuelve a ejecutar la operación.
 */
class IdempotencyGuard
{
    public static function keyFrom(Request $request): ?string
    {
        $key = $request->headers->get('Idempotency-Key');
        if ($key === null || $key === '') {
            return null;
        }

        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{7,79}$/', $key)) {
            throw ValidationException::withMessages([
                'Idempotency-Key' => 'La clave de idempotencia debe tener entre 8 y 80 caracteres.',
            ]);
        }

        return $key;
    }

    public function claim(int $companyId, string $operation, ?string $key, ?int $expectedResourceId = null): ?Model
    {
        if ($key === null) {
            return null;
        }

        $existing = $this->find($companyId, $operation, $key);
        if ($existing) {
            return $this->replay($existing, $expectedResourceId);
        }

        try {
            IdempotencyKey::create([
                'company_id' => $companyId,
                'operation' => $operation,
                'idempotency_key' => $key,
            ]);
        } catch (UniqueConstraintViolationException) {
            $existing = $this->find($companyId, $operation, $key);
            if ($existing) {
                return $this->replay($existing, $expectedResourceId);
            }
        }

        return null;
    }

    public function complete(int $companyId, string $operation, ?string $key, Model $resource): void
    {
        if ($key === null) {
            return;
        }

        IdempotencyKey::query()
            ->where('company_id', $companyId)
            ->where('operation', $operation)
            ->where('idempotency_key', $key)
            ->update([
                'resource_type' => $resource::class,
                'resource_id' => $resource->getKey(),
            ]);
    }

    private function find(int $companyId, string $operation, string $key): ?IdempotencyKey
    {
        $query = IdempotencyKey::query()
            ->where('company_id', $companyId)
            ->where('operation', $operation)
            ->where('idempotency_key', $key);

        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function replay(IdempotencyKey $record, ?int $expectedResourceId): Model
    {
        if ($expectedResourceId !== null && $record->resource_id && (int) $record->resource_id !== $expectedResourceId) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'La clave ya se usó en otra operación.',
                'code' => 'IDEMPOTENCY_CONFLICT',
            ], 409));
        }

        if (! $record->resource_type || ! $record->resource_id) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'La operación todavía se está registrando.',
                'code' => 'IDEMPOTENCY_IN_PROGRESS',
            ], 409));
        }

        $resource = $record->resource_type::query()->find($record->resource_id);
        if (! $resource) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'La operación original ya no está disponible.',
                'code' => 'IDEMPOTENCY_LOST',
            ], 409));
        }

        return $resource;
    }
}
