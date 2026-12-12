<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\HomepageSetting;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class EventShareImageController extends Controller
{
    /**
     * Повертає JPEG для Open Graph. Telegram та частина інших соцмереж не
     * підтримують AVIF у прев'ю, тому кешуємо конвертовану версію на сервері.
     */
    public function show(Request $request, Event $event): Response
    {
        abort_unless($event->isPubliclyAnnounced(), 404);

        $settings = HomepageSetting::query()->first(['updated_at', 'smm_image', 'banner_image', 'logo']);
        $sourcePaths = array_unique(array_filter([
            $event->smm_image,
            $event->image,
            $settings?->smm_image,
            $settings?->banner_image,
            $settings?->logo,
        ]));

        $key = 'event-share-image:v1:'.$event->getKey();
        $version = hash('sha256', serialize([$event->updated_at?->toISOString(), $settings?->updated_at?->toISOString(), $sourcePaths]));
        $cache = Cache::store('file');
        $entry = $cache->get($key);

        if (($entry['version'] ?? null) !== $version) {
            // Coalesce concurrent encodes without blocking other PHP workers.
            $entry = $cache->lock($key.':lock', 180)->get(function () use ($cache, $key, $version, $sourcePaths): array {
                $entry = $cache->get($key);
                if (($entry['version'] ?? null) === $version) {
                    return $entry;
                }

                $jpeg = $this->generateJpeg($sourcePaths);
                $entry = ['version' => $version, 'jpeg' => $jpeg, 'etag' => $jpeg === null ? null : hash('sha256', $jpeg)];
                $cache->put($key, $entry, $jpeg === null ? now()->addMinute() : now()->addHours(4));

                return $entry;
            });

            abort_if($entry === false, 503, 'Image is being prepared.', ['Retry-After' => '2']);
        }

        $jpeg = $entry['jpeg'];
        abort_if($jpeg === null, 404);

        $response = response($jpeg, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Length' => (string) strlen($jpeg),
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setEtag($entry['etag']);
        $response->isNotModified($request);

        return $response;
    }

    private function generateJpeg(array $sourcePaths): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        foreach ($sourcePaths as $sourcePath) {
            $source = MediaStorage::contents($sourcePath);
            $size = $source === null || strlen($source) > 12 * 1024 * 1024 ? false : @getimagesizefromstring($source);
            if ($size === false || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > 12_000_000) {
                continue;
            }

            $image = @imagecreatefromstring($source);
            if ($image === false) {
                continue;
            }

            $width = imagesx($image);
            $height = imagesy($image);
            $scale = min(1, 1600 / max($width, $height));
            $outputWidth = max(1, (int) round($width * $scale));
            $outputHeight = max(1, (int) round($height * $scale));
            $canvas = imagecreatetruecolor($outputWidth, $outputHeight);
            if ($canvas === false) {
                imagedestroy($image);

                continue;
            }

            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $outputWidth, $outputHeight, $width, $height);
            imageinterlace($canvas, true);

            ob_start();
            $written = imagejpeg($canvas, null, 85);
            $jpeg = ob_get_clean();

            imagedestroy($canvas);
            imagedestroy($image);

            if ($written && is_string($jpeg) && $jpeg !== '') {
                return $jpeg;
            }
        }

        return null;
    }
}
