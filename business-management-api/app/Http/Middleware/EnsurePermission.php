<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige un permiso de Spatie. super_admin pasa siempre.
 * Si el catálogo todavía no está instalado, un admin de empresa conserva la acción.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if ($user->hasRole('super_admin')) {
            return $next($request);
        }

        try {
            if ($user->hasPermissionTo($permission)) {
                return $next($request);
            }
        } catch (PermissionDoesNotExist) {
            if ($user->hasRole('admin') || $user->role?->name === 'admin') {
                return $next($request);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'No tiene permiso para esta acción.',
            'code'    => 'FORBIDDEN_PERMISSION',
        ], 403);
    }
}
