<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PucAccount;
use App\Models\User;
use App\Services\Accounting\JournalEntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_admin_cannot_assign_super_admin_by_id_or_name(): void
    {
        $super = Role::findOrCreate('super_admin', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $viewer = Role::findOrCreate('viewer', 'web');

        [$company, $actor] = $this->companyAdmin($admin);

        $this->actingAs($actor)->postJson('/api/users', [
            'name' => 'Escalado',
            'email' => 'escalado@example.com',
            'password' => 'secret-secret',
            'role_id' => $super->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['role']);

        $this->actingAs($actor)->postJson('/api/users', [
            'name' => 'Escalado dos',
            'email' => 'escalado2@example.com',
            'password' => 'secret-secret',
            'role' => 'super_admin',
        ])->assertStatus(422)->assertJsonValidationErrors(['role']);

        $this->actingAs($actor)->postJson('/api/users', [
            'name' => 'Confuso',
            'email' => 'confuso@example.com',
            'password' => 'secret-secret',
            'role' => 'viewer',
            'role_id' => $admin->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['role']);

        $this->assertDatabaseMissing('users', ['email' => 'escalado@example.com']);
        $this->assertFalse(User::where('email', 'escalado2@example.com')->exists());

        $this->actingAs($actor)->postJson('/api/users', [
            'name' => 'Consulta',
            'email' => 'consulta@example.com',
            'password' => 'secret-secret',
            'role_id' => $viewer->id,
        ])->assertCreated();

        $this->assertTrue(User::where('email', 'consulta@example.com')->first()->hasRole('viewer'));
    }

    public function test_super_admin_can_create_another_super_admin(): void
    {
        $super = Role::findOrCreate('super_admin', 'web');
        $actor = User::create([
            'name' => 'Plataforma',
            'email' => 'plataforma@example.com',
            'password' => 'secret-secret',
        ]);
        $actor->assignRole($super);

        $this->actingAs($actor)->postJson('/api/admin/users', [
            'name' => 'Otro super',
            'email' => 'otro-super@example.com',
            'password' => 'secret-secret',
            'role' => 'super_admin',
        ])->assertCreated();

        $this->assertTrue(User::where('email', 'otro-super@example.com')->first()->hasRole('super_admin'));
    }

    public function test_user_without_permission_cannot_post_or_adjust_stock(): void
    {
        Permission::findOrCreate('accounting.post', 'web');
        Permission::findOrCreate('inventory.adjust', 'web');
        $adminRole = Role::findOrCreate('admin', 'web');
        $adminRole->givePermissionTo(['accounting.post', 'inventory.adjust']);
        Role::findOrCreate('user', 'web');

        [$company, $admin] = $this->companyAdmin($adminRole);
        $viewer = User::create([
            'name' => 'Consulta',
            'email' => 'consulta-permiso@example.com',
            'password' => 'secret-secret',
            'company_id' => $company->id,
        ]);
        $viewer->assignRole('user');

        $account = PucAccount::withoutCompany()->create([
            'company_id' => $company->id,
            'code' => '110505',
            'name' => 'Caja',
            'level' => 5,
            'type' => 'activo',
            'nature' => 'debito',
            'allows_entries' => true,
        ]);

        $voucher = app(JournalEntryService::class)->create([
            'company_id' => $company->id,
            'created_by' => $admin->id,
            'voucher_type' => 'diario',
            'date' => '2026-11-27',
            'description' => 'Cierre de prueba',
            'lines' => [
                ['account_id' => $account->id, 'debit' => 1000, 'credit' => 0, 'description' => 'Debe'],
                ['account_id' => $account->id, 'debit' => 0, 'credit' => 1000, 'description' => 'Haber'],
            ],
        ]);

        $this->actingAs($viewer)
            ->postJson('/api/accounting/vouchers/'.$voucher->id.'/post')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN_PERMISSION');

        $this->actingAs($viewer)
            ->postJson('/api/inventory/movements', [])
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN_PERMISSION');

        $this->actingAs($admin)
            ->postJson('/api/accounting/vouchers/'.$voucher->id.'/post')
            ->assertOk();
    }

    public function test_suspended_user_token_is_rejected_and_revoked(): void
    {
        [$company, $user] = $this->companyAdmin(Role::findOrCreate('admin', 'web'));
        $token = $user->createToken('sesion')->plainTextToken;

        $user->update(['is_active' => false]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertForbidden()
            ->assertJsonPath('code', 'ACCOUNT_SUSPENDED');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_suspended_company_blocks_existing_token_and_login(): void
    {
        [$company, $user] = $this->companyAdmin(Role::findOrCreate('admin', 'web'));
        $token = $user->createToken('sesion')->plainTextToken;

        $company->update(['is_active' => false]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertForbidden()
            ->assertJsonPath('code', 'COMPANY_SUSPENDED');

        $this->assertSame(0, $user->fresh()->tokens()->count());

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret-secret',
        ])->assertForbidden()->assertJsonPath('code', 'COMPANY_SUSPENDED');
    }

    private function companyAdmin(Role $adminRole): array
    {
        $company = Company::create([
            'name' => 'Empresa Autorizada',
            'nit' => (string) random_int(800000000, 899999999),
            'razon_social' => 'Empresa Autorizada SAS',
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Admin empresa',
            'email' => 'admin-'.$company->nit.'@example.com',
            'password' => 'secret-secret',
            'company_id' => $company->id,
            'role_id' => $adminRole->id,
        ]);
        $user->assignRole($adminRole);

        return [$company, $user];
    }
}
