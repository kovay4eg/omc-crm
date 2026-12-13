<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\AdminProAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_filament_hides_and_protects_admin_pro_from_ordinary_admins(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);
        $ordinaryAdmin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($ordinaryAdmin);

        $this->assertFalse(UserResource::canEdit($adminPro));
        $this->assertFalse(UserResource::canDelete($adminPro));
        $this->assertFalse(UserResource::getEloquentQuery()->whereKey($adminPro)->exists());
    }

    public function test_filament_does_not_allow_deleting_self_or_the_last_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->assertFalse(UserResource::canDelete($admin));

        $editor = User::factory()->create(['role' => 'editor']);
        $this->assertTrue(UserResource::canDelete($editor));
    }

    public function test_filament_role_change_revokes_the_users_mobile_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $editor = User::factory()->create(['role' => 'editor']);
        $token = $editor->createToken('Editor phone')->accessToken;
        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $editor->getRouteKey()])
            ->fillForm([
                'name' => $editor->name,
                'email' => $editor->email,
                'role' => 'content',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('content', $editor->fresh()->role);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->id]);
    }

    public function test_filament_admin_pro_can_choose_gender_when_creating_user(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);
        $this->actingAs($adminPro);

        Livewire::test(CreateUser::class)
            ->assertFormFieldIsVisible('gender')
            ->assertFormSet(['gender' => 'unspecified'])
            ->fillForm([
                'name' => 'Новий користувач',
                'email' => 'created-by-admin-pro@example.test',
                'password' => 'secure-password',
                'role' => 'editor',
                'gender' => 'female',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', ['email' => 'created-by-admin-pro@example.test', 'gender' => 'female']);
    }

    public function test_filament_ordinary_admins_cannot_assign_gender_via_hidden_field(): void
    {
        $ordinaryAdmin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($ordinaryAdmin);

        Livewire::test(CreateUser::class)
            ->assertFormFieldIsHidden('gender')
            ->fillForm([
                'name' => 'Новий користувач',
                'email' => 'created-by-admin@example.test',
                'password' => 'secure-password',
                'role' => 'editor',
                'gender' => 'male',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', ['email' => 'created-by-admin@example.test', 'gender' => null]);
    }

    public function test_filament_only_loads_an_existing_gender_for_admin_pro_and_preserves_it_on_edit(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);
        $ordinaryAdmin = User::factory()->create(['role' => 'admin']);
        $editor = User::factory()->create(['role' => 'editor', 'gender' => 'other']);

        $this->actingAs($ordinaryAdmin);
        Livewire::test(EditUser::class, ['record' => $editor->getRouteKey()])
            ->assertFormFieldIsHidden('gender')
            ->assertSet('data.gender', null);

        $this->actingAs($adminPro);
        Livewire::test(EditUser::class, ['record' => $editor->getRouteKey()])
            ->assertFormSet(['gender' => 'other'])
            ->fillForm(['name' => 'Оновлене імʼя'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', ['id' => $editor->id, 'name' => 'Оновлене імʼя', 'gender' => 'other']);
    }
}
