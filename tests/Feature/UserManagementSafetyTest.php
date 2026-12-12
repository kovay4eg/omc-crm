<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource;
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
}
