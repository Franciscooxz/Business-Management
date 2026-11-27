<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\Auth\AccessRevoker;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /** Roles que un admin de empresa puede conceder. super_admin queda fuera. */
    private const COMPANY_ROLES = [
        'admin',
        'accountant',
        'sales',
        'warehouse',
        'payroll_officer',
        'viewer',
        'user',
    ];

    public function index(Request $request)
    {
        $authUser = auth()->user();
        $query = User::with('roles');

        // Scope: admin solo ve usuarios de su empresa; super_admin ve todos
        if (! $authUser->hasRole('super_admin')) {
            $query->where('company_id', $authUser->company_id)
                  ->whereDoesntHave('roles', fn($q) => $q->where('name', 'super_admin'));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', fn($q) => $q->where('name', $request->role));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('company_id') && $authUser->hasRole('super_admin')) {
            $query->where('company_id', $request->company_id);
        }

        $allowedOrderBy = ['name', 'email', 'created_at'];
        $orderBy = in_array($request->get('order_by', 'created_at'), $allowedOrderBy)
            ? $request->get('order_by', 'created_at')
            : 'created_at';
        $order = in_array(strtolower($request->get('order', 'desc')), ['asc', 'desc'])
            ? strtolower($request->get('order', 'desc'))
            : 'desc';

        $perPage = min(max((int) $request->get('per_page', 15), 1), 100);
        $users   = $query->orderBy($orderBy, $order)->paginate($perPage);

        return response()->json([
            'success'    => true,
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
                'per_page'     => $users->perPage(),
                'total'        => $users->total(),
                'from'         => $users->firstItem(),
                'to'           => $users->lastItem(),
            ],
            'data' => $users->map(fn($user) => $this->formatUser($user)),
        ], 200);
    }

    public function store(StoreUserRequest $request)
    {
        $authUser  = auth()->user();
        $companyId = $authUser->hasRole('super_admin')
            ? ($request->company_id ?? null)
            : $authUser->company_id;
        $role = $this->requestedRole($request, true);

        $user = User::create([
            'name'       => $request->name,
            'email'      => $request->email,
            'password'   => $request->password,
            'role_id'    => $role->id,
            'company_id' => $companyId,
            'is_active'  => true,
        ]);

        $user->syncRoles([$role->name]);

        $user->load('roles');

        return response()->json([
            'success' => true,
            'message' => 'Usuario creado exitosamente.',
            'data'    => $this->formatUser($user),
        ], 201);
    }

    public function show(string $id)
    {
        $user = $this->findUser($id);

        return response()->json([
            'success' => true,
            'data'    => $this->formatUser($user),
        ], 200);
    }

    public function update(UpdateUserRequest $request, string $id)
    {
        $user = $this->findUser($id);

        $data = $request->only(['name', 'email', 'password', 'is_active']);

        if ($request->filled('role') || $request->filled('role_id')) {
            $role = $this->requestedRole($request, true);
            $data['role_id'] = $role->id;
            $user->syncRoles([$role->name]);
        }

        // Super admin puede reasignar empresa
        if (auth()->user()->hasRole('super_admin') && $request->filled('company_id')) {
            $data['company_id'] = $request->company_id ?: null;
        }

        $user->update($data);
        $user->refresh();

        if (! $user->is_active) {
            AccessRevoker::revokeUser($user);
        }

        $user->load('roles');

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado.',
            'data'    => $this->formatUser($user),
        ], 200);
    }

    public function destroy(string $id)
    {
        $user = $this->findUser($id);

        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes eliminar tu propia cuenta.',
            ], 403);
        }

        if ($user->hasRole('super_admin')) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar al super administrador.',
            ], 403);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Usuario eliminado.',
        ], 200);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function findUser(string $id): User
    {
        $authUser = auth()->user();
        $user     = User::with('roles')->findOrFail($id);

        // Admin solo puede gestionar usuarios de su empresa
        if (! $authUser->hasRole('super_admin') && $user->hasRole('super_admin')) {
            abort(403, 'No tiene acceso a este usuario.');
        }

        if (! $authUser->hasRole('super_admin') && $user->company_id !== $authUser->company_id) {
            abort(403, 'No tiene acceso a este usuario.');
        }

        return $user;
    }

    private function requestedRole(Request $request, bool $required): ?Role
    {
        $byName = $request->filled('role')
            ? Role::where('name', $request->role)->where('guard_name', 'web')->first()
            : null;
        $byId = $request->filled('role_id')
            ? Role::where('id', $request->role_id)->where('guard_name', 'web')->first()
            : null;

        if ($request->filled('role') && ! $byName) {
            throw ValidationException::withMessages(['role' => 'El rol seleccionado no existe.']);
        }

        if ($request->filled('role_id') && ! $byId) {
            throw ValidationException::withMessages(['role_id' => 'El rol seleccionado no existe.']);
        }

        if ($byName && $byId && $byName->id !== $byId->id) {
            throw ValidationException::withMessages(['role' => 'El rol y el role_id no coinciden.']);
        }

        $role = $byName ?? $byId;
        if (! $role) {
            if ($required) {
                throw ValidationException::withMessages(['role' => 'El rol es obligatorio.']);
            }

            return null;
        }

        $actor = auth()->user();
        $allowed = $actor->hasRole('super_admin')
            || ($role->name !== 'super_admin' && in_array($role->name, self::COMPANY_ROLES, true));

        if (! $allowed) {
            throw ValidationException::withMessages(['role' => 'No puede asignar ese rol.']);
        }

        return $role;
    }

    private function formatUser(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'role'       => $user->roles->first()?->name ?? '—',
            'role_id'    => $user->role_id,
            'company_id' => $user->company_id,
            'is_active'  => $user->is_active,
            'created_at' => $user->created_at,
        ];
    }
}
