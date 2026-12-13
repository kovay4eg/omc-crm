<?php

namespace Tests\Feature\Api\V1;

use App\Models\AdminProAssignment;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WebsiteAppearanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pro_manages_the_same_independent_appearance_switches_as_web(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($admin);
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/website-appearance')
            ->assertOk()
            ->assertJsonPath('data.holiday_logos_enabled', false)
            ->assertJsonPath('data.winter_decor_enabled', false);

        $this->patchJson('/api/v1/website-appearance', ['holiday_logos_enabled' => true])
            ->assertOk()
            ->assertJsonPath('data.holiday_logos_enabled', true)
            ->assertJsonPath('data.winter_decor_enabled', false);

        $this->patchJson('/api/v1/website-appearance', ['winter_decor_enabled' => true])
            ->assertOk()
            ->assertJsonPath('data.holiday_logos_enabled', true)
            ->assertJsonPath('data.winter_decor_enabled', true);

        $this->patchJson('/api/v1/website-appearance', [
            'holiday_logos_enabled' => false,
            'maintenance_mode' => true,
        ])->assertOk();

        $this->assertDatabaseHas('site_settings', [
            'holiday_logos_enabled' => false,
            'winter_decor_enabled' => true,
            'maintenance_mode' => false,
        ]);
        $this->assertDatabaseHas('system_logs', ['action' => 'toggle_holiday_logos']);
        $this->assertDatabaseHas('system_logs', ['action' => 'toggle_winter_decor']);

        $this->patchJson('/api/v1/website-appearance', ['winter_decor_enabled' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('winter_decor_enabled');
    }

    public function test_all_other_crm_roles_are_forbidden(): void
    {
        foreach (['admin', 'editor', 'content'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]));

            $this->getJson('/api/v1/website-appearance')->assertForbidden();
            $this->patchJson('/api/v1/website-appearance', ['winter_decor_enabled' => true])
                ->assertForbidden();
        }

        $this->assertFalse(SiteSetting::query()->exists());
    }
}
