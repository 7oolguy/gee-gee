<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_super_admin_creates_a_user_with_a_role(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $clerk = Role::findOrCreate('stock_clerk', 'web');

        Livewire::test(CreateUser::class)->fillForm([
            'name' => 'Maria', 'email' => 'maria@example.com', 'password' => 'Senha-forte-123', 'roles' => [$clerk->id],
        ])->call('create')->assertHasNoFormErrors();

        $maria = User::where('email', 'maria@example.com')->first();
        $this->assertTrue(Hash::check('Senha-forte-123', $maria->password));
        $this->assertSame(['stock_clerk'], $maria->getRoleNames()->all());
    }

    public function test_blank_password_on_edit_keeps_the_current_one_and_roles_can_be_changed(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $user = User::factory()->create();
        $hash = $user->password;
        $clerk = Role::findOrCreate('stock_clerk', 'web');

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['name' => 'Novo nome', 'password' => '', 'roles' => [$clerk->id]])
            ->call('save')->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame('Novo nome', $user->name);
        $this->assertSame($hash, $user->password);
        $this->assertTrue($user->hasRole('stock_clerk'));
    }

    public function test_you_cannot_delete_yourself_or_change_your_own_roles(): void
    {
        $me = User::factory()->superAdmin()->create();
        $this->actingAs($me);

        Livewire::test(ListUsers::class)->assertActionHidden(TestAction::make(DeleteAction::class)->table($me));
        Livewire::test(EditUser::class, ['record' => $me->getKey()])
            ->assertActionHidden(DeleteAction::class)
            ->assertFormFieldDisabled('roles');
    }

    public function test_role_that_can_edit_users_cannot_touch_super_admins_or_grant_that_role(): void
    {
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--no-interaction' => true]);
        $manager = Role::findOrCreate('user_manager', 'web')->givePermissionTo(['ViewAny:User', 'Update:User']);
        $this->actingAs(User::factory()->create()->assignRole($manager));
        $boss = User::factory()->superAdmin()->create();
        $staff = User::factory()->create();

        $this->get(UserResource::getUrl('edit', ['record' => $boss]))->assertForbidden();
        $this->get(UserResource::getUrl('edit', ['record' => $staff]))->assertSuccessful();

        $superAdminRoleId = Role::findByName('super_admin', 'web')->getKey();

        Livewire::test(EditUser::class, ['record' => $staff->getKey()])
            ->assertFormFieldExists('roles', fn ($field): bool => ! array_key_exists($superAdminRoleId, $field->getOptions()))
            ->fillForm(['roles' => [$superAdminRoleId]])
            ->call('save')
            ->assertHasFormErrors(['roles.0']);

        $this->assertFalse($staff->refresh()->isSuperAdmin());
    }

    public function test_role_cards_describe_what_each_role_opens(): void
    {
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--no-interaction' => true]);
        $clerk = Role::findOrCreate('stock_clerk', 'web')->givePermissionTo(['ViewAny:Item', 'ViewAny:Purchase', 'Update:Item']);
        $empty = Role::findOrCreate('new_role', 'web');
        $this->actingAs(User::factory()->superAdmin()->create());
        $superAdmin = Role::findByName('super_admin', 'web');

        Livewire::test(CreateUser::class)->assertFormFieldExists('roles', fn ($field): bool => $field->getOptions()[$clerk->id] === 'Stock clerk'
            && $field->getDescriptions()[$clerk->id] === 'Pode ver: Compras, Itens.'
            && $field->getDescriptions()[$empty->id] === 'Ainda sem permissões de acesso.'
            && $field->getDescriptions()[$superAdmin->id] === 'Acesso total, inclusive equipe e permissões.');
    }
}
