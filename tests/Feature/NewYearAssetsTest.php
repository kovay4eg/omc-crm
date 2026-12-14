<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NewYearAssetsTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('appearanceSettings')]
    public function test_homepage_favicon_and_preloader_follow_the_festive_mode(
        string $date,
        bool $logosEnabled,
        bool $decorEnabled,
        bool $newYearAssets,
    ): void {
        CarbonImmutable::setTestNow(CarbonImmutable::parse($date, 'Europe/Kyiv'));

        try {
            SiteSetting::query()->create([
                'holiday_logos_enabled' => $logosEnabled,
                'winter_decor_enabled' => $decorEnabled,
            ]);

            $this->assertAssets($this->get('/')->assertOk(), $newYearAssets);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public static function appearanceSettings(): array
    {
        return [
            'winter mode on' => ['2026-12-14 12:00:00', true, true, true],
            'snow without holiday logos' => ['2026-12-14 12:00:00', false, true, false],
            'calendar logo setting alone on an ordinary day' => ['2026-12-14 12:00:00', true, false, false],
            'calendar New Year theme' => ['2026-12-28 00:00:00', true, false, true],
            'New Year ends at Kyiv midnight' => ['2027-01-03 00:00:00', true, false, false],
            'calendar theme explicitly disabled' => ['2026-12-31 12:00:00', false, false, false],
            'unrelated holiday without winter decor' => ['2027-02-14 12:00:00', true, false, false],
        ];
    }

    public function test_new_year_assets_can_be_checked_in_local_preview(): void
    {
        $this->assertAssets($this->get('/?holiday-preview=new-year')->assertOk(), true);
        $this->assertAssets($this->get('/?holiday-preview=valentines')->assertOk(), false);
    }

    public function test_app_download_page_shares_the_festive_favicon_and_preloader(): void
    {
        SiteSetting::query()->create([
            'holiday_logos_enabled' => true,
            'winter_decor_enabled' => true,
        ]);

        $this->assertAssets($this->get(route('app.download'))->assertOk(), true);
    }

    public function test_favicons_have_small_files_for_tabs_and_apple_devices(): void
    {
        $basePath = public_path('images/holiday/new-year-favicon');

        $this->assertLessThan(16_384, filesize($basePath.'.svg'));
        foreach ([32 => 3072, 180 => 12_288] as $size => $maximumBytes) {
            $path = $basePath.'-'.$size.'.png';
            [$width, $height, $type] = getimagesize($path);

            $this->assertSame([$size, $size, IMAGETYPE_PNG], [$width, $height, $type]);
            $this->assertLessThan($maximumBytes, filesize($path));
        }
    }

    public function test_responsive_garland_files_stay_lightweight(): void
    {
        foreach (['v2' => 80_000, 'tablet' => 130_000, 'wide' => 185_000] as $variant => $maximumBytes) {
            $path = public_path("images/holiday/winter-garland-{$variant}.webp");

            $this->assertSame(IMAGETYPE_WEBP, getimagesize($path)[2]);
            $this->assertLessThan($maximumBytes, filesize($path));
        }
    }

    private function assertAssets(TestResponse $response, bool $newYearAssets): void
    {
        if ($newYearAssets) {
            $response->assertSee('id="sitePreloader" class="site-preloader site-preloader--new-year"', false)
                ->assertSee('class="site-preloader-logo" src="'.asset('images/holiday/logos/first-day-winter.svg').'?v=', false)
                ->assertSeeInOrder([
                    'class="site-preloader-garland" aria-hidden="true"',
                    asset('images/holiday/winter-garland-v2.webp'),
                    asset('images/holiday/winter-garland-tablet.webp'),
                    asset('images/holiday/winter-garland-wide.webp'),
                    'loading="lazy"',
                    'class="site-preloader-garland-light"',
                ], false)
                ->assertSee('rel="icon" href="'.asset('images/holiday/new-year-favicon.svg').'?v=', false)
                ->assertSee('rel="icon" href="'.asset('images/holiday/new-year-favicon-32.png').'?v=', false)
                ->assertSee('rel="apple-touch-icon" href="'.asset('images/holiday/new-year-favicon-180.png').'?v=', false)
                ->assertDontSee('class="site-preloader-greeting"', false)
                ->assertDontSee('site-preloader-garland-sprig', false)
                ->assertDontSee('З Новим роком!');
        } else {
            $response->assertSee('id="sitePreloader" class="site-preloader"', false)
                ->assertSee('rel="icon" href="'.asset('favicon-omc.png').'"', false)
                ->assertDontSee('class="site-preloader-garland"', false)
                ->assertDontSee('new-year-favicon', false);
        }
    }
}
