<?php

namespace App\Traits;

use App\Services\Documents\DocumentNumber;
use RuntimeException;

trait GeneratesConsecutive
{
    protected static function bootGeneratesConsecutive(): void
    {
        static::creating(function ($model) {
            if (empty($model->{static::getConsecutiveColumn()})) {
                $model->{static::getConsecutiveColumn()} = static::nextConsecutive($model);
            }
        });
    }

    protected static function getConsecutiveColumn(): string
    {
        return 'consecutive';
    }

    protected static function getConsecutiveGroupBy(): array
    {
        return ['company_id'];
    }

    protected static function nextConsecutive($model): int
    {
        $companyId = (int) ($model->company_id ?? 0);
        if ($companyId === 0) {
            throw new RuntimeException('El documento no tiene empresa para asignar consecutivo.');
        }

        $series = (new static())->getTable();
        if (method_exists(static::class, 'getConsecutiveExtraGroupBy')) {
            foreach (static::getConsecutiveExtraGroupBy() as $column) {
                $series .= ':'.($model->{$column} ?? '');
            }
        }

        return app(DocumentNumber::class)->next($companyId, $series);
    }
}
