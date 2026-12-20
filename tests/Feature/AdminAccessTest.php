<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_role_cannot_enter_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_super_admin_reaches_every_resource_without_explicit_permissions(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        foreach (['/admin', '/admin/items', '/admin/purchases', '/admin/sells', '/admin/loja', '/admin/shield/roles'] as $url) {
            $this->get($url)->assertSuccessful();
        }
    }

    public function test_role_only_sees_resources_it_has_permissions_for(): void
    {
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--no-interaction' => true]);
        $role = Role::findOrCreate('stock_clerk', 'web')->givePermissionTo('ViewAny:Item');
        $this->actingAs(User::factory()->create()->assignRole($role));

        $this->get('/admin/items')->assertSuccessful();
        $this->get('/admin/sells')->assertForbidden();
        $this->get('/admin/shield/roles')->assertForbidden();
    }
}
