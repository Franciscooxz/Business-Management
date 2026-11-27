<?php

namespace App\Services\Documents;

use App\Models\DocumentSequence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Reserva el siguiente consecutivo por empresa y serie.
 * MySQL y PostgreSQL bloquean la fila. La unicidad impide repetir el número.
 */
class DocumentNumber
{
    public function next(int $companyId, string $series): int
    {
        return DB::transaction(function () use ($companyId, $series) {
            $row = $this->lock($companyId, $series);
            $next = (int) $row->last_number + 1;
            $row->update(['last_number' => $next]);

            return $next;
        }, 3);
    }

    public function format(int $companyId, string $series, string $prefix, int $width = 6): string
    {
        return $prefix.str_pad((string) $this->next($companyId, $series), $width, '0', STR_PAD_LEFT);
    }

    private function lock(int $companyId, string $series): DocumentSequence
    {
        $existing = $this->lockedQuery($companyId, $series)->first();
        if ($existing) {
            return $existing;
        }

        try {
            DocumentSequence::create([
                'company_id' => $companyId,
                'series' => $series,
                'last_number' => 0,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Otra transacción creó la serie. Se toma esa fila.
        }

        return $this->lockedQuery($companyId, $series)->firstOrFail();
    }

    private function lockedQuery(int $companyId, string $series): Builder
    {
        $query = DocumentSequence::query()
            ->where('company_id', $companyId)
            ->where('series', $series);

        $driver = $query->getModel()->getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            $query->lockForUpdate();
        }

        return $query;
    }
}
