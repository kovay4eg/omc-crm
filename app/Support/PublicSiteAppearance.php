<?php

namespace App\Support;

use App\Enums\SnowIntensity;
use App\Models\SiteSetting;

final readonly class PublicSiteAppearance
{
    /** @param array{key: string, greeting: ?string}|null $holidayTheme */
    private function __construct(
        public ?array $holidayTheme,
        public bool $winterDecorEnabled,
        public SnowIntensity $snowIntensity,
        public bool $newYearAssets,
    ) {}

    public static function forRequest(): self
    {
        $request = request();
        $appearance = $request->attributes->get(self::class);

        if ($appearance instanceof self) {
            return $appearance;
        }

        $settings = SiteSetting::query()->first();
        $holidayLogosEnabled = (bool) $settings?->holiday_logos_enabled;
        $winterDecorEnabled = (bool) $settings?->winter_decor_enabled;
        $previewKey = app()->environment(['local', 'testing'])
            ? $request->string('holiday-preview')->toString()
            : '';

        $theme = $previewKey !== ''
            ? HolidayTheme::preview($previewKey)
            : HolidayTheme::forSite($holidayLogosEnabled, $winterDecorEnabled);

        $appearance = new self(
            holidayTheme: $theme,
            winterDecorEnabled: $winterDecorEnabled,
            snowIntensity: $settings?->snowIntensityPreset() ?? SnowIntensity::Medium,
            newYearAssets: ($theme['key'] ?? null) === 'new-year'
                || ($previewKey === '' && $holidayLogosEnabled && $winterDecorEnabled),
        );

        $request->attributes->set(self::class, $appearance);

        return $appearance;
    }
}
