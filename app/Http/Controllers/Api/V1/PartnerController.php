<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FooterSetting;
use App\Support\MediaUrl;
use App\Support\PartnerLogoOptimizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartnerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->items($request, FooterSetting::query()->first())]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'logos' => ['required', 'array', 'min:1', 'max:5'],
            'logos.*' => ['image', 'max:5120', 'dimensions:max_width=2500,max_height=2500'],
        ]);
        $settings = FooterSetting::query()->firstOrCreate([]);
        $logos = $settings->partner_logos ?? [];
        abort_if(count($logos) + count($data['logos']) > 5, 422, 'Можна зберегти не більше 5 логотипів.');
        foreach ($request->file('logos') as $logo) {
            $path = $logo->store('footer-partners', 'public');
            PartnerLogoOptimizer::optimize($path);
            $logos[] = $path;
        }
        $settings->partner_logos = $logos;
        $settings->save();
        system_log('update_footer_partners', 'Додано логотипи партнерів з мобільного застосунку.');

        return response()->json(['data' => $this->items($request, $settings->refresh())]);
    }

    public function destroy(Request $request, int $index): JsonResponse
    {
        $data = $request->validate([
            'expected_id' => ['sometimes', 'required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ]);
        $settings = FooterSetting::query()->firstOrFail();
        $logos = array_values($settings->partner_logos ?? []);
        abort_unless(array_key_exists($index, $logos), 404, 'Логотип не знайдено.');
        abort_if(
            isset($data['expected_id']) && ! hash_equals($this->logoId($logos[$index]), $data['expected_id']),
            409,
            'Список логотипів змінився. Оновіть сторінку та повторіть спробу.',
        );
        array_splice($logos, $index, 1);
        $settings->partner_logos = $logos;
        $settings->save();
        system_log('update_footer_partners', 'Видалено логотип партнера з мобільного застосунку.');

        return response()->json(['data' => $this->items($request, $settings->refresh())]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'list', 'min:1', 'max:5'],
            'ids.*' => ['required', 'string', 'distinct:strict', 'regex:/\A[a-f0-9]{64}\z/'],
        ]);

        $settings = DB::transaction(function () use ($data) {
            $settings = FooterSetting::query()->lockForUpdate()->firstOrFail();
            $logos = array_values($settings->partner_logos ?? []);
            $pathsById = [];
            foreach ($logos as $path) {
                $pathsById[$this->logoId($path)] = $path;
            }

            abort_if(
                count($data['ids']) !== count($logos) || array_diff($data['ids'], array_keys($pathsById)) !== [],
                409,
                'Список логотипів змінився. Оновіть сторінку та повторіть спробу.',
            );

            $settings->partner_logos = array_map(fn (string $id) => $pathsById[$id], $data['ids']);
            if ($settings->isDirty('partner_logos')) {
                $settings->save();
                system_log('update_footer_partners', 'Змінено порядок логотипів партнерів з мобільного застосунку.');
            }

            return $settings;
        });

        return response()->json(['data' => $this->items($request, $settings)]);
    }

    private function items(Request $request, ?FooterSetting $settings): array
    {
        return collect($settings?->partner_logos ?? [])->values()->map(fn (string $path, int $index) => [
            'index' => $index,
            'id' => $this->logoId($path),
            'image_url' => MediaUrl::storage($path),
        ])->all();
    }

    private function logoId(string $path): string
    {
        return hash('sha256', $path);
    }
}
