<?php

namespace App\Http\Middleware;

use App\Services\Auth\AccessRevoker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un token ya emitido deja de servir si la cuenta o su empresa están suspendidas.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->is_active === false) {
            AccessRevoker::revokeUser($user);

            return response()->json([
                'success' => false,
                'message' => 'Su cuenta ha sido desactivada. Contacte al administrador.',
                'code'    => 'ACCOUNT_SUSPENDED',
            ], 403);
        }

        if ($user->company_id) {
            $company = $user->relationLoaded('company') ? $user->company : $user->company()->first();

            if (! $company || $company->is_active === false) {
                AccessRevoker::revokeUser($user);

                return response()->json([
                    'success' => false,
                    'message' => 'La empresa está suspendida.',
                    'code'    => 'COMPANY_SUSPENDED',
                ], 403);
            }
        }

        return $next($request);
    }
}
