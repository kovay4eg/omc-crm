<?php

namespace Tests\Feature;

use App\Filament\Widgets\HolidayAppearanceControl;
use App\Models\AdminProAssignment;
use App\Models\SiteSetting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SnowIntensityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pro_can_set_intensity_with_decor_disabled_and_it_applies_when_enabled(): void
    {
        $this->actingAsAdminPro();
        $settings = SiteSetting::query()->create(['holiday_logos_enabled' => true]);

        Livewire::test(HolidayAppearanceControl::class)
            ->assertSee('Інтенсивність снігу')
            ->assertSet('snowIntensity', 'medium')
            ->set('snowIntensity', 'heavy')
            ->call('saveSnowIntensity')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('site_settings', [
            'id' => $settings->id,
            'holiday_logos_enabled' => true,
            'winter_decor_enabled' => false,
            'snow_intensity' => 'heavy',
        ]);
        $this->assertDatabaseHas('system_logs', ['action' => 'update_snow_intensity']);
        $this->get('/')->assertOk()
            ->assertDontSee('id="omcSnowfall"', false)
            ->assertDontSee('js/winter-snowfall.js', false);

        Livewire::test(HolidayAppearanceControl::class)
            ->assertSet('snowIntensity', 'heavy')
            ->call('toggleWinterDecor');

        $this->get('/')->assertOk()
            ->assertSee('data-snow-intensity="heavy"', false)
            ->assertSee('js/winter-snowfall.js?v=', false);
    }

    public function test_public_site_uses_medium_for_default_and_unrecognized_values(): void
    {
        $settings = SiteSetting::query()->create(['winter_decor_enabled' => true]);

        $this->get('/')->assertOk()->assertSee('data-snow-intensity="medium"', false);

        $settings->snow_intensity = 'unknown';
        $settings->save();

        $this->get('/')->assertOk()->assertSee('data-snow-intensity="medium"', false);
    }

    public function test_invalid_intensity_is_rejected_without_creating_settings(): void
    {
        $this->actingAsAdminPro();

        Livewire::test(HolidayAppearanceControl::class)
            ->set('snowIntensity', 'unlimited')
            ->call('saveSnowIntensity')
            ->assertHasErrors(['snowIntensity']);

        $this->assertDatabaseCount('site_settings', 0);
        $this->assertDatabaseMissing('system_logs', ['action' => 'update_snow_intensity']);
    }

    public function test_save_action_rejects_an_ordinary_administrator(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertFalse(HolidayAppearanceControl::canView());

        $this->get(route('filament.admin.pages.dashboard'))->assertOk()
            ->assertDontSee('Інтенсивність снігу');

        $widget = new HolidayAppearanceControl;
        $widget->snowIntensity = 'heavy';
        try {
            $widget->saveSnowIntensity();
            $this->fail('Saving must be rejected even if the widget action is called directly.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseCount('site_settings', 0);
    }

    private function actingAsAdminPro(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($admin);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }
}
