<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Filament\Resources\EventSummaries\EventSummaryResource;
use App\Filament\Resources\EventSummaries\Pages\CreateEventSummary;
use App\Filament\Resources\EventSummaries\Pages\EditEventSummary;
use App\Filament\Resources\EventSummaries\Pages\ListEventSummaries;
use App\Models\Event;
use App\Models\EventSummary;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StandaloneEventSummaryAdminTest extends TestCase
{
    use RefreshDatabase;

    public static function crmRoles(): array
    {
        return [
            'administrator' => ['admin'],
            'editor' => ['editor'],
            'content maker' => ['content'],
        ];
    }

    #[DataProvider('crmRoles')]
    public function test_every_crm_role_can_publish_a_summary_for_today_without_an_announcement(string $role): void
    {
        Storage::fake('public');
        $author = $this->actingAsPanelUser($role);

        $this->get(EventSummaryResource::getUrl('create'))
            ->assertOk()
            ->assertSee('Створити підсумок без анонсу');

        Livewire::test(ListEventSummaries::class)
            ->assertActionVisible('create')
            ->assertActionHasUrl('create', EventSummaryResource::getUrl('create'))
            ->assertSee('Створити підсумок без анонсу');

        Livewire::test(CreateEventSummary::class)
            ->fillForm([
                'title' => 'Підсумок зустрічі',
                'event_date' => today()->toDateString(),
                'summary.summary' => 'Текст підсумку зустрічі.',
                'summary.status' => EventSummary::STATUS_PUBLISHED,
                'summary.smm_image' => [UploadedFile::fake()->image('cover.jpg')],
                'new_images' => [UploadedFile::fake()->image('first.jpg'), UploadedFile::fake()->image('second.jpg')],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(EventSummaryResource::getUrl('index'));

        $event = Event::query()->sole();
        $summary = $event->summary()->sole();

        $this->assertTrue($event->summary_only);
        $this->assertSame($author->id, $event->user_id);
        $this->assertFalse((bool) $event->has_registration_button);
        $this->assertSame('none', $event->registration_type);
        $this->assertNull($event->image);
        $this->assertSame(today()->toDateString(), $event->event_date->toDateString());
        $this->assertSame($author->id, $summary->user_id);
        $this->assertNotNull($summary->published_at);
        $this->assertTrue($summary->isPubliclyVisible());
        $this->assertNotNull($summary->smm_image);
        Storage::disk('public')->assertExists($summary->smm_image);
        $images = $summary->images()->get();
        $this->assertSame([1, 2], $images->pluck('sort_order')->all());
        Storage::disk('public')->assertExists($images->pluck('image')->all());
        $this->assertSame('created', $summary->histories()->sole()->action);

        Livewire::test(ListEventSummaries::class)
            ->assertCanSeeTableRecords([$event])
            ->assertSee('Без анонсу');
    }

    public function test_draft_can_be_previewed_then_edited_and_published(): void
    {
        $this->actingAsPanelUser();

        Livewire::test(CreateEventSummary::class)
            ->fillForm([
                'title' => 'Початкова назва',
                'event_date' => today()->subDay()->toDateString(),
                'description' => 'Початковий вступ.',
                'summary.summary' => 'Чернетка для перегляду.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $event = Event::query()->sole();
        $summary = $event->summary()->sole();
        $this->assertFalse($summary->isPubliclyVisible());
        $this->assertNull($summary->published_at);
        $this->get(route('event-summaries.show', $summary))->assertNotFound();
        $this->get(route('event-summaries.preview', $event))->assertOk()->assertSeeText('Чернетка для перегляду.');

        Livewire::test(EditEventSummary::class, ['record' => $event->getRouteKey()])
            ->assertActionVisible('preview')
            ->assertActionHidden('open_smm_page')
            ->fillForm([
                'title' => 'Уточнена назва',
                'event_date' => today()->toDateString(),
                'description' => '',
                'summary.summary' => 'Готовий підсумок.',
                'summary.status' => EventSummary::STATUS_PUBLISHED,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Уточнена назва', $event->fresh()->title);
        $this->assertSame('', $event->fresh()->description);
        $this->assertTrue($summary->fresh()->isPubliclyVisible());
        $this->assertTrue($summary->histories()->where('action', 'published')->exists());
        $this->get(route('event-summaries.show', $summary))->assertOk()->assertSeeText('Готовий підсумок.');
    }

    public function test_future_dates_are_rejected_and_other_roles_cannot_create_summaries(): void
    {
        $this->actingAsPanelUser('editor');

        Livewire::test(CreateEventSummary::class)
            ->fillForm([
                'title' => 'Майбутній захід',
                'event_date' => today()->addDay()->toDateString(),
                'summary.summary' => 'Текст підсумку.',
            ])
            ->call('create')
            ->assertHasFormErrors(['event_date' => 'before_or_equal']);

        $this->actingAsPanelUser('user');
        Livewire::test(CreateEventSummary::class)->assertForbidden();
        $this->get(EventSummaryResource::getUrl('create'))->assertForbidden();

        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('event_summaries', 0);
    }

    public function test_an_existing_announcement_can_still_get_a_summary_without_changing_its_details(): void
    {
        $this->actingAsPanelUser();
        $event = Event::query()->create([
            'title' => 'Раніше анонсований захід',
            'description' => 'Опис анонсу.',
            'event_date' => today()->subDay(),
            'status' => EventStatus::Published,
        ]);

        Livewire::test(EditEventSummary::class, ['record' => $event->getRouteKey()])
            ->assertDontSee('Дані заходу без анонсу')
            ->fillForm([
                'summary.summary' => 'Підсумок раніше анонсованого заходу.',
                'summary.status' => EventSummary::STATUS_PUBLISHED,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($event->fresh()->summary_only);
        $this->assertSame('Раніше анонсований захід', $event->fresh()->title);
        $this->assertSame('Опис анонсу.', $event->fresh()->description);
        $this->assertTrue($event->summary()->sole()->isPubliclyVisible());
    }

    private function actingAsPanelUser(string $role = 'content'): User
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return $user;
    }
}
