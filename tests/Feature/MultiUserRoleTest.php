<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiUserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchasing_user_is_redirected_to_purchasing_dashboard_and_can_access_management_pages(): void
    {
        $purchasing = User::factory()->purchasing()->create([
            'password' => 'secret-pass',
        ]);

        $this->post(route('login.store'), [
            'email' => $purchasing->email,
            'password' => 'secret-pass',
        ])->assertRedirect(route('dashboard'));

        $this->get('/')->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('suppliers.index'))->assertOk();
        $this->get(route('users.index'))->assertOk();
        $this->get(route('outlet.dashboard'))->assertForbidden();
    }

    public function test_outlet_user_is_redirected_to_outlet_dashboard_and_blocked_from_purchasing_routes(): void
    {
        foreach (['Outlet Sekala', 'Outlet Atap Langit'] as $outletName) {
            $outlet = User::factory()->outlet($outletName)->create([
                'password' => 'secret-pass',
            ]);

            $this->post(route('login.store'), [
                'email' => $outlet->email,
                'password' => 'secret-pass',
            ])->assertRedirect(route('outlet.dashboard'));

            $this->get('/')->assertRedirect(route('outlet.dashboard'));
            $this->get(route('outlet.dashboard'))
                ->assertOk()
                ->assertSee($outletName);

            $this->get(route('dashboard'))->assertForbidden();
            $this->get(route('suppliers.index'))->assertForbidden();
            $this->get(route('users.index'))->assertForbidden();

            $this->post(route('logout'))->assertRedirect(route('login'));
        }
    }

    public function test_purchasing_can_create_edit_and_delete_users_with_outlet_validation(): void
    {
        $purchasing = User::factory()->purchasing()->create();

        $this->actingAs($purchasing)
            ->post(route('users.store'), [
                'name' => 'Staf Outlet Baru',
                'email' => 'outlet-baru@takar.test',
                'role' => User::ROLE_OUTLET,
                'outlet_name' => '',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('outlet_name');

        $this->actingAs($purchasing)
            ->post(route('users.store'), [
                'name' => 'Staf Outlet Baru',
                'email' => 'outlet-baru@takar.test',
                'role' => User::ROLE_OUTLET,
                'outlet_name' => 'Outlet Sekala Dago',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('users.index'));

        $created = User::query()->where('email', 'outlet-baru@takar.test')->firstOrFail();
        $this->assertSame(User::ROLE_OUTLET, $created->role);
        $this->assertSame('Outlet Sekala Dago', $created->outlet_name);

        $this->actingAs($purchasing)
            ->put(route('users.update', $created), [
                'name' => 'Staff Purchasing Baru',
                'email' => 'outlet-baru@takar.test',
                'role' => User::ROLE_PURCHASING,
                'outlet_name' => 'Outlet Lama',
            ])
            ->assertRedirect(route('users.index'));

        $created->refresh();
        $this->assertSame(User::ROLE_PURCHASING, $created->role);
        $this->assertNull($created->outlet_name);

        $this->actingAs($purchasing)
            ->put(route('users.update', $purchasing), [
                'name' => $purchasing->name,
                'email' => $purchasing->email,
                'role' => User::ROLE_OUTLET,
                'outlet_name' => 'Outlet Test',
            ])
            ->assertSessionHas('error');

        $this->assertSame(User::ROLE_PURCHASING, $purchasing->fresh()->role);

        $this->actingAs($purchasing)
            ->delete(route('users.destroy', $purchasing))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $purchasing->id]);

        $this->actingAs($purchasing)
            ->delete(route('users.destroy', $created))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }
}
