<?php

namespace App\Filament\Resources\EventSummaries\Pages;

use App\Filament\Resources\EventSummaries\EventSummaryResource;
use App\Filament\Resources\EventSummaries\Pages\Concerns\AttachesSummaryImages;
use App\Models\EventSummary;
use App\Models\EventSummaryHistory;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditEventSummary extends EditRecord
{
    use AttachesSummaryImages;

    protected static string $resource = EventSummaryResource::class;

    protected bool $summaryExistedBeforeSave = false;

    protected array $summaryBeforeSave = [];

    protected array $eventBeforeSave = [];

    protected array $imageIdsBeforeSave = [];

    public function getTitle(): string
    {
        return $this->record->summary()->exists()
            ? 'Редагувати підсумок заходу'
            : 'Створити підсумок заходу';
    }

    protected function beforeSave(): void
    {
        $summary = $this->record
            ->summary()
            ->with('images')
            ->first();

        $this->summaryExistedBeforeSave = $summary !== null;

        $this->summaryBeforeSave = $summary?->only([
            'summary',
            'status',
            'smm_title',
            'smm_description',
            'smm_image',
        ]) ?? [];

        $this->imageIdsBeforeSave = $summary?->images->modelKeys() ?? [];

        $this->eventBeforeSave = $this->record->summary_only ? $this->standaloneDetails() : [];
    }

    protected function afterSave(): void
    {
        $summary = $this->record
            ->summary()
            ->with('images')
            ->first();

        if (! $summary) {
            return;
        }

        $this->attachSummaryImages($summary);

        if (
            $summary->status === EventSummary::STATUS_PUBLISHED
            && $summary->published_at === null
        ) {
            $summary->update([
                'published_at' => now(),
            ]);
        }

        if (
            $summary->status === EventSummary::STATUS_DRAFT
            && $summary->published_at !== null
        ) {
            $summary->update([
                'published_at' => null,
            ]);
        }

        $summary->refresh()->load('images');

        $changes = [];

        if (
            $this->summaryExistedBeforeSave
            && ($this->summaryBeforeSave['summary'] ?? null) !== $summary->summary
        ) {
            $changes['summary'] = [
                'old' => $this->summaryBeforeSave['summary'] ?? null,
                'new' => $summary->summary,
            ];
        }

        if (
            $this->summaryExistedBeforeSave
            && ($this->summaryBeforeSave['status'] ?? null) !== $summary->status
        ) {
            $changes['status'] = [
                'old' => $this->summaryBeforeSave['status'] ?? null,
                'new' => $summary->status,
            ];
        }

        foreach (['smm_title', 'smm_description', 'smm_image'] as $field) {
            if (
                $this->summaryExistedBeforeSave
                && ($this->summaryBeforeSave[$field] ?? null) !== $summary->{$field}
            ) {
                $changes[$field] = [
                    'old' => $this->summaryBeforeSave[$field] ?? null,
                    'new' => $summary->{$field},
                ];
            }
        }

        if ($this->record->summary_only) {
            foreach ($this->standaloneDetails() as $field => $value) {
                if (($this->eventBeforeSave[$field] ?? null) !== $value) {
                    $changes[$field] = ['old' => $this->eventBeforeSave[$field] ?? null, 'new' => $value];
                }
            }
        }

        $imageIdsAfterSave = $summary->images->modelKeys();

        $addedImages = array_values(array_diff(
            $imageIdsAfterSave,
            $this->imageIdsBeforeSave,
        ));

        $removedImages = array_values(array_diff(
            $this->imageIdsBeforeSave,
            $imageIdsAfterSave,
        ));

        if ($addedImages || $removedImages) {
            $changes['images'] = [
                'added' => count($addedImages),
                'removed' => count($removedImages),
            ];
        }

        if (! $this->summaryExistedBeforeSave) {
            $action = 'created';

            $description = $summary->status === EventSummary::STATUS_PUBLISHED
                ? 'Створено та опубліковано підсумок заходу.'
                : 'Створено чернетку підсумку заходу.';
        } elseif (
            ($this->summaryBeforeSave['status'] ?? null) !== EventSummary::STATUS_PUBLISHED
            && $summary->status === EventSummary::STATUS_PUBLISHED
        ) {
            $action = 'published';
            $description = 'Опубліковано підсумок заходу.';
        } elseif (
            ($this->summaryBeforeSave['status'] ?? null) === EventSummary::STATUS_PUBLISHED
            && $summary->status === EventSummary::STATUS_DRAFT
        ) {
            $action = 'unpublished';
            $description = 'Підсумок заходу знято з публікації.';
        } elseif ($changes) {
            $action = 'updated';
            $description = 'Оновлено підсумок заходу.';
        } else {
            return;
        }

        EventSummaryHistory::create([
            'event_summary_id' => $summary->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
            'changes' => $changes ?: null,
        ]);

        system_log(
            'update_event_summary',
            $description.' Захід: '.$this->record->title
        );
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = $this->collectSummaryImages($data);

        if ($this->record->summary_only) {
            $data['description'] ??= '';
        }

        return $data;
    }

    private function standaloneDetails(): array
    {
        return [
            'title' => $this->record->title,
            'event_date' => $this->record->event_date->toDateString(),
            'description' => $this->record->description,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open_smm_page')
                ->label('Відкрити SMM-сторінку')
                ->icon(Heroicon::ArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => route('event-summaries.show', [
                    'eventSummary' => $this->record->summary,
                ]))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->record->summary?->isPubliclyVisible() === true),

            Action::make('preview')
                ->label('Попередній перегляд')
                ->icon(Heroicon::Eye)
                ->color('gray')
                ->url(fn (): string => route('event-summaries.preview', [
                    'event' => $this->record,
                ]))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->record->summary()->exists()),
        ];
    }
}
