<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_an_admin_can_create_another_admin_who_can_log_in(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $actor = User::factory()->create(['role' => UserRole::Admin]);
        app(TenantContext::class)->clear();

        $this->actingAs($actor)->withSession(['admin_organization_id' => $organization->id]);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Equipe administrativa');
        $this->get(route('admin.users.create'))->assertOk()->assertSee('Criar administrador');

        $this->post(route('admin.users.store'), [
            'name' => 'Maria da Silva',
            'email' => '  MARIA@EXAMPLE.TEST ',
            'password' => 'senha123',
            'password_confirmation' => 'senha123',
            'role' => UserRole::Owner->value,
        ])->assertRedirect(route('admin.users.index'));

        app(TenantContext::class)->set($organization);
        $created = User::query()->where('email', 'maria@example.test')->firstOrFail();
        $this->assertSame($organization->id, $created->organization_id);
        $this->assertSame(UserRole::Admin, $created->role);
        $this->assertTrue(Hash::check('senha123', $created->password));
        $audit = AuditLog::query()->where('action', 'admin.created')->firstOrFail();
        $this->assertSame($actor->id, $audit->user_id);
        $this->assertStringNotContainsString('senha123', json_encode($audit->after_values));
        app(TenantContext::class)->clear();

        $this->post(route('admin.logout'))->assertRedirect(route('login'));
        $this->post(route('admin.login.store'), [
            'organization_slug' => $organization->slug,
            'email' => 'maria@example.test',
            'password' => 'senha123',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($created);
    }

    public function test_email_is_unique_within_the_organization_and_password_is_validated(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        app(TenantContext::class)->set($first);
        $actor = User::factory()->create(['role' => UserRole::Owner]);
        app(TenantContext::class)->set($second);
        User::factory()->create(['email' => 'colaborador@example.test']);
        app(TenantContext::class)->clear();

        $this->actingAs($actor)->withSession(['admin_organization_id' => $first->id]);
        $data = [
            'name' => 'Outro administrador',
            'email' => 'colaborador@example.test',
            'password' => 'senha123',
            'password_confirmation' => 'senha123',
        ];

        $this->post(route('admin.users.store'), $data)->assertRedirect(route('admin.users.index'));
        $this->post(route('admin.users.store'), $data)->assertSessionHasErrors('email');
        $this->post(route('admin.users.store'), array_replace($data, [
            'email' => 'terceiro@example.test',
            'password' => 'abc1234',
            'password_confirmation' => 'diferente',
        ]))->assertSessionHasErrors('password');
    }

    public function test_an_admin_cannot_change_the_owner_or_manage_another_organizations_accounts(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        app(TenantContext::class)->set($first);
        $actor = User::factory()->create(['role' => UserRole::Admin]);
        $owner = User::factory()->create(['role' => UserRole::Owner, 'email' => 'owner@example.test']);
        app(TenantContext::class)->set($second);
        $other = User::factory()->create(['email' => 'other@example.test']);
        app(TenantContext::class)->clear();

        $this->actingAs($actor)->withSession(['admin_organization_id' => $first->id]);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('owner@example.test')->assertDontSee('other@example.test');
        $this->get(route('admin.users.edit', $owner))->assertForbidden();
        $this->put(route('admin.users.update', $owner), [
            'name' => 'Nome alterado', 'email' => 'owner@example.test',
        ])->assertForbidden();
        $this->delete(route('admin.users.destroy', $owner))->assertForbidden();
        $this->get(route('admin.users.edit', $other))->assertNotFound();
        $this->delete(route('admin.users.destroy', $other))->assertNotFound();
    }

    public function test_an_admin_can_edit_deactivate_and_reactivate_another_admin_without_exposing_passwords_in_audit(): void
    {
        $organization = Organization::factory()->create();
        app(TenantContext::class)->set($organization);
        $actor = User::factory()->create(['role' => UserRole::Owner]);
        $target = User::factory()->create(['email' => 'target@example.test', 'password' => 'senha-anterior-123']);
        app(TenantContext::class)->clear();

        $this->actingAs($actor)->withSession(['admin_organization_id' => $organization->id]);
        $this->put(route('admin.users.update', $target), [
            'name' => 'Nome Atualizado',
            'email' => 'novo@example.test',
            'password' => 'nova1234',
            'password_confirmation' => 'nova1234',
        ])->assertRedirect(route('admin.users.index'));

        $target->refresh();
        $this->assertSame('novo@example.test', $target->email);
        $this->assertTrue(Hash::check('nova1234', $target->password));
        $this->assertFalse(Hash::check('senha-anterior-123', $target->password));

        $this->delete(route('admin.users.destroy', $actor))->assertForbidden();
        $this->delete(route('admin.users.destroy', $target))->assertRedirect(route('admin.users.index'));
        $this->assertSoftDeleted($target);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Desativado');

        $this->post(route('admin.logout'))->assertRedirect(route('login'));
        $this->post(route('admin.login.store'), [
            'organization_slug' => $organization->slug,
            'email' => 'novo@example.test',
            'password' => 'nova1234',
        ])->assertSessionHasErrors('email');
        $this->post(route('admin.login.store'), [
            'organization_slug' => $organization->slug,
            'email' => $actor->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.users.restore', $target))->assertRedirect(route('admin.users.index'));
        $this->assertNull($target->fresh()->deleted_at);

        $this->post(route('admin.logout'))->assertRedirect(route('login'));
        $this->post(route('admin.login.store'), [
            'organization_slug' => $organization->slug,
            'email' => 'novo@example.test',
            'password' => 'nova1234',
        ])->assertRedirect(route('admin.dashboard'));

        app(TenantContext::class)->set($organization);
        $logs = AuditLog::query()->where('auditable_type', User::class)->get();
        $this->assertSame(['admin.updated', 'admin.deactivated', 'admin.reactivated'], $logs->pluck('action')->all());
        $this->assertStringNotContainsString('nova1234', $logs->toJson());
    }
}
