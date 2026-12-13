<?php

namespace Tests\Feature\Api\V1;

use App\Models\AdminProAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileMailAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_adminpro_password_is_required_to_grant_or_revoke_mail_access(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'password' => 'test-only-password']);
        $otherAdmin = User::factory()->create(['role' => 'admin', 'password' => 'test-only-password']);
        $editor = User::factory()->create(['role' => 'editor']);
        AdminProAssignment::transferTo($owner);
        $route = '/api/v1/users/'.$editor->id.'/mail-access';
        $validPayload = ['enabled' => true, 'current_password' => 'test-only-password'];

        Sanctum::actingAs($otherAdmin, ['crm:access']);
        $this->patchJson($route, $validPayload)->assertForbidden();
        $this->assertFalse($editor->canAccessAdminProMail());
        Sanctum::actingAs($owner, ['crm:access']);
        $this->patchJson($route, ['enabled' => true])->assertUnprocessable();
        $this->patchJson($route, ['enabled' => true, 'current_password' => 'wrong'])->assertUnprocessable();
        $this->patchJson($route, $validPayload)->assertOk()->assertJsonPath('data.mail_access', true);
        $this->assertTrue($editor->refresh()->canAccessAdminProMail());
        $this->patchJson($route, array_replace($validPayload, ['enabled' => false]))
            ->assertOk()->assertJsonPath('data.mail_access', false);
        $this->assertFalse($editor->refresh()->canAccessAdminProMail());
    }
}
