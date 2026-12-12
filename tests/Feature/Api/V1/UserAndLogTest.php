<?php

namespace Tests\Feature\Api\V1;

use App\Models\AdminProAssignment;
use App\Models\SystemLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserAndLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_manage_crm_users(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $this->getJson('/api/v1/users', $this->headers($editor))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);
        $this->postJson('/api/v1/users', [
            'name' => 'Новий редактор',
            'email' => 'editor@example.com',
            'password' => 'secure-password',
            'role' => 'editor',
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'editor@example.com');

        $this->assertDatabaseHas('system_logs', ['action' => 'create_user']);
    }

    public function test_activity_logs_are_admin_only_and_include_mobile_context(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $editor = User::factory()->create(['role' => 'editor']);
        SystemLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'mobile_login',
            'description' => 'Вхід із застосунку',
            'source' => 'mobile_app',
            'device_name' => 'Test phone',
            'platform' => 'android',
        ]);

        $this->getJson('/api/v1/activity-logs', $this->headers($editor))->assertForbidden();
        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/activity-logs')
            ->assertOk()
            ->assertJsonPath('data.0.source', 'mobile_app')
            ->assertJsonPath('data.0.device_name', 'Test phone');

        SystemLog::query()->create([
            'action' => 'site_backup_created',
            'description' => 'Створено резервну копію сайту та БД на резервному сервері.',
            'source' => 'system',
            'device_name' => 'site-20261029T211938Z',
            'platform' => 'server',
        ]);

        $this->getJson('/api/v1/activity-logs?source=system')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'site_backup_created')
            ->assertJsonPath('data.0.source', 'system')
            ->assertJsonPath('data.0.device_name', 'site-20261029T211938Z');
    }

    public function test_admin_cannot_demote_self_or_the_last_administrator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $this->patchJson('/api/v1/users/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'editor',
        ])->assertUnprocessable();

        $this->assertSame('admin', $admin->fresh()->role);

        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $this->patchJson('/api/v1/users/'.$otherAdmin->id, [
            'name' => $otherAdmin->name,
            'email' => $otherAdmin->email,
            'role' => 'editor',
        ])->assertOk();

        $this->assertSame('editor', $otherAdmin->fresh()->role);
    }

    public function test_password_and_role_changes_revoke_existing_mobile_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'editor']);
        $passwordToken = $target->createToken('Compromised phone')->accessToken;
        $oldRememberToken = $target->remember_token;
        DB::table('sessions')->insert([
            'id' => 'editor-web-session',
            'user_id' => $target->id,
            'payload' => 'test',
            'last_activity' => now()->timestamp,
        ]);
        Sanctum::actingAs($admin);

        $this->patchJson('/api/v1/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'password' => 'new-secure-password',
            'role' => 'editor',
        ])->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $passwordToken->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'editor-web-session']);
        $this->assertNotSame($oldRememberToken, $target->fresh()->remember_token);

        $roleToken = $target->createToken('Old role phone')->accessToken;
        $this->patchJson('/api/v1/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'role' => 'content',
        ])->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $roleToken->id]);
    }

    public function test_non_security_profile_change_keeps_existing_mobile_tokens(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'editor']);
        $token = $target->createToken('Editor phone')->accessToken;
        Sanctum::actingAs($admin);

        $this->patchJson('/api/v1/users/'.$target->id, [
            'name' => 'Оновлене імʼя',
            'email' => $target->email,
            'role' => 'editor',
        ])->assertOk();

        $this->assertDatabaseHas('personal_access_tokens', ['id' => $token->id]);
    }

    public function test_api_cannot_change_admin_pro_account(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $this->patchJson('/api/v1/users/'.$adminPro->id, [
            'name' => 'Стороння зміна',
            'email' => $adminPro->email,
            'role' => 'editor',
        ])->assertForbidden();
    }

    private function headers(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('Test')->plainTextToken];
    }
}
