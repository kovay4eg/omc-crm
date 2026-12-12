<?php

namespace App\Filament\Resources\EventSummaries\Pages;

use App\Enums\EventStatus;
use App\Filament\Resources\EventSummaries\EventSummaryResource;
use App\Filament\Resources\EventSummaries\Pages\Concerns\AttachesSummaryImages;
use App\Filament\Resources\EventSummaries\Schemas\EventSummaryForm;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;

class CreateEventSummary extends CreateRecord
{
    use AttachesSummaryImages;

    protected static string $resource = EventSummaryResource::class;

    protected static bool $canCreateAnother = false;

    protected ?bool $hasDatabaseTransactions = true;

    public function getTitle(): string
    {
        return 'Створити підсумок без анонсу';
    }

    public function form(Schema $schema): Schema
    {
        return EventSummaryForm::configure($schema, creatingStandalone: true);
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Зберегти підсумок')
            ->submit(null)
            ->action('create');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResourceUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = $this->collectSummaryImages($data);

        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'event_date' => $data['event_date'],
            'status' => EventStatus::Published,
            'summary_only' => true,
            'has_registration_button' => false,
            'registration_type' => 'none',
            'user_id' => auth()->id(),
        ];
    }

    protected function afterCreate(): void
    {
        $summary = $this->record->summary()->firstOrFail();

        $this->attachSummaryImages($summary);

        if ($summary->isPublished()) {
            $summary->update(['published_at' => now()]);
        }

        $description = $summary->isPublished()
            ? 'Створено та опубліковано підсумок без анонсу.'
            : 'Створено чернетку підсумку без анонсу.';

        $summary->histories()->create([
            'user_id' => auth()->id(),
            'action' => 'created',
            'description' => $description,
            'changes' => $this->newImages ? ['images' => ['added' => $summary->images()->count(), 'removed' => 0]] : null,
        ]);

        system_log('create_event_summary', $description.' Захід: '.$this->record->title);
    }
}
