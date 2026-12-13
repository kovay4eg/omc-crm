<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebsiteAppearanceController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $this->authorizeAdminPro($request);

        return $this->response(SiteSetting::query()->first());
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorizeAdminPro($request);

        $data = $request->validate([
            'holiday_logos_enabled' => ['sometimes', 'required', 'boolean'],
            'winter_decor_enabled' => ['sometimes', 'required', 'boolean'],
        ]);
        abort_if($data === [], 422, 'Не передано жодного налаштування.');

        $settings = SiteSetting::query()->firstOrCreate([]);
        $settings->fill($data)->save();

        if ($settings->wasChanged('holiday_logos_enabled')) {
            system_log(
                'toggle_holiday_logos',
                $settings->holiday_logos_enabled ? 'Увімкнено автоматичні святкові логотипи.' : 'Вимкнено автоматичні святкові логотипи.',
            );
        }

        if ($settings->wasChanged('winter_decor_enabled')) {
            system_log(
                'toggle_winter_decor',
                $settings->winter_decor_enabled ? 'Увімкнено святкову гірлянду та снігопад.' : 'Вимкнено святкову гірлянду та снігопад.',
            );
        }

        return $this->response($settings);
    }

    private function authorizeAdminPro(Request $request): void
    {
        abort_unless($request->user()?->isAdminPro(), 403, 'Керування святковим оформленням доступне лише AdminPro.');
    }

    private function response(?SiteSetting $settings): JsonResponse
    {
        return response()->json(['data' => [
            'holiday_logos_enabled' => (bool) $settings?->holiday_logos_enabled,
            'winter_decor_enabled' => (bool) $settings?->winter_decor_enabled,
        ]]);
    }
}
