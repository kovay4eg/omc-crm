<?php

namespace App\Filament\Resources\EventSummaries\Pages\Concerns;

use App\Models\EventSummary;

trait AttachesSummaryImages
{
    protected array $newImages = [];

    protected function collectSummaryImages(array $data): array
    {
        $this->newImages = array_values(array_filter(
            $data['new_images'] ?? [],
            fn ($path): bool => is_string($path) && $path !== '',
        ));

        unset($data['new_images']);

        return $data;
    }

    protected function attachSummaryImages(EventSummary $summary): void
    {
        $nextSortOrder = (int) $summary->images()->max('sort_order');

        foreach (array_unique($this->newImages) as $imagePath) {
            if ($summary->images()->where('image', $imagePath)->exists()) {
                continue;
            }

            $summary->images()->create([
                'image' => $imagePath,
                'sort_order' => ++$nextSortOrder,
            ]);
        }
    }
}
