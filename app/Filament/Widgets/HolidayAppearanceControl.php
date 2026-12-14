<?php

namespace App\Filament\Widgets;

use App\Enums\SnowIntensity;
use App\Models\SiteSetting;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class HolidayAppearanceControl extends Widget
{
    protected string $view = 'filament.widgets.holiday-appearance-control';

    protected int|string|array $columnSpan = 'full';

    public bool $holidayLogosEnabled = false;

    public bool $winterDecorEnabled = false;

    public string $snowIntensity = SnowIntensity::Medium->value;

    public static function canView(): bool
    {
        return Auth::user()?->isAdminPro() ?? false;
    }

    public function mount(): void
    {
        $settings = SiteSetting::query()->first();
        $this->holidayLogosEnabled = (bool) $settings?->holiday_logos_enabled;
        $this->winterDecorEnabled = (bool) $settings?->winter_decor_enabled;
        $this->snowIntensity = ($settings?->snowIntensityPreset() ?? SnowIntensity::Medium)->value;
    }

    public function toggleHolidayLogos(): void
    {
        $this->authorizeAdminPro();
        $settings = SiteSetting::query()->firstOrCreate([]);
        $settings->holiday_logos_enabled = ! $settings->holiday_logos_enabled;
        $settings->save();
        $this->holidayLogosEnabled = $settings->holiday_logos_enabled;

        system_log(
            'toggle_holiday_logos',
            $this->holidayLogosEnabled ? 'Увімкнено автоматичні святкові логотипи.' : 'Вимкнено автоматичні святкові логотипи.',
        );

        $this->notify('Святкові логотипи', $this->holidayLogosEnabled);
    }

    public function toggleWinterDecor(): void
    {
        $this->authorizeAdminPro();
        $settings = SiteSetting::query()->firstOrCreate([]);
        $settings->winter_decor_enabled = ! $settings->winter_decor_enabled;
        $settings->save();
        $this->winterDecorEnabled = $settings->winter_decor_enabled;

        system_log(
            'toggle_winter_decor',
            $this->winterDecorEnabled ? 'Увімкнено святкову гірлянду та снігопад.' : 'Вимкнено святкову гірлянду та снігопад.',
        );

        $this->notify('Гірлянда та снігопад', $this->winterDecorEnabled);
    }

    public function saveSnowIntensity(): void
    {
        $this->authorizeAdminPro();

        $validated = $this->validate(
            ['snowIntensity' => ['required', Rule::enum(SnowIntensity::class)]],
            [
                'snowIntensity.required' => 'Оберіть інтенсивність снігу.',
                'snowIntensity.enum' => 'Оберіть один із доступних рівнів інтенсивності снігу.',
            ],
        );
        $preset = SnowIntensity::from($validated['snowIntensity']);
        $settings = SiteSetting::query()->first() ?? new SiteSetting;
        $settings->snow_intensity = $preset->value;

        if ($settings->isDirty('snow_intensity')) {
            $settings->save();
            system_log('update_snow_intensity', 'Інтенсивність снігу: '.$preset->label().'.');
        }

        Notification::make()
            ->title('Інтенсивність снігу збережено')
            ->success()
            ->send();
    }

    private function authorizeAdminPro(): void
    {
        abort_unless(Auth::user()?->isAdminPro(), 403);
    }

    private function notify(string $feature, bool $enabled): void
    {
        Notification::make()
            ->title($feature.' '.($enabled ? 'увімкнено' : 'вимкнено'))
            ->color($enabled ? 'success' : 'gray')
            ->send();
    }
}
