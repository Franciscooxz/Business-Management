<?php

namespace App\Rules;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * exists acotado a la empresa del usuario autenticado.
 * La regla de Laravel sobre el nombre de la tabla no usa el scope de Eloquent.
 */
class CompanyRules
{
    public static function exists(string $table, string $column = 'id'): Exists
    {
        $rule = Rule::exists($table, $column);
        $companyId = auth()->user()?->company_id;

        if (! $companyId) {
            return $rule->where(fn ($query) => $query->whereRaw('1 = 0'));
        }

        return $rule->where('company_id', (int) $companyId);
    }
}
