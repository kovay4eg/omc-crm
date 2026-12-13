<?php

namespace Tests\Feature\Api\V1;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MobileEventSummaryTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('crmRoles')]
    public function test_crm_roles_can_create_and_update_a_summary_without_an_announcement(string $role): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => $role]), ['crm:access']);

        $id = $this->postJson('/api/v1/event-summaries', [
            'title' => 'Захід без анонсу',
            'event_date' => today()->toDateString(),
            'description' => 'Короткий опис',
            'summary' => 'Чернетка підсумку',
            'status' => 'draft',
        ])->assertCreated()
            ->assertJsonPath('data.event.summary_only', true)
            ->assertJsonPath('data.summary.status', 'draft')
            ->json('data.event.id');

        $this->getJson('/api/v1/events?scope=all')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/events/'.$id)->assertNotFound();
        $this->getJson('/api/v1/events/'.$id.'/summary')
            ->assertOk()->assertJsonPath('data.event.description', 'Короткий опис');

        $this->postJson('/api/v1/events/'.$id.'/summary', [
            'title' => 'Уточнена назва',
            'event_date' => today()->subDay()->toDateString(),
            'description' => null,
            'summary' => 'Готовий підсумок',
            'status' => 'published',
        ])->assertOk()
            ->assertJsonPath('data.event.title', 'Уточнена назва')
            ->assertJsonPath('data.event.description', '')
            ->assertJsonPath('data.summary.status', 'published');

        $this->assertDatabaseHas('events', ['id' => $id, 'summary_only' => true, 'registration_type' => 'none']);
        $this->assertDatabaseHas('event_summary_histories', ['action' => 'published']);
    }

    public function test_upcoming_cancelled_and_draft_events_cannot_get_a_summary(): void
    {
        $user = User::factory()->create(['role' => 'content']);
        $upcoming = $this->event($user, EventStatus::Published, today());
        $cancelled = $this->event($user, EventStatus::Cancelled, today()->subDay());
        $draft = $this->event($user, EventStatus::Draft, today()->subDay());
        $past = $this->event($user, EventStatus::Rescheduled, today()->subDay());

        Sanctum::actingAs($user, ['crm:access']);
        foreach ([$upcoming, $cancelled, $draft] as $event) {
            $this->postJson('/api/v1/events/'.$event->id.'/summary', [
                'summary' => 'Не публікувати',
                'status' => 'published',
            ])->assertUnprocessable();
        }
        $this->getJson('/api/v1/events?scope=active')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $upcoming->id)
            ->assertJsonPath('data.0.is_past', false);
        $this->getJson('/api/v1/event-summaries')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.event.id', $past->id);

        $body = ['summary' => 'Початковий текст', 'status' => 'draft', 'create_only' => true];
        $this->postJson('/api/v1/events/'.$past->id.'/summary', $body + ['title' => 'Не змінювати анонс'])
            ->assertOk()->assertJsonPath('data.event.title', $past->title);
        $this->postJson('/api/v1/events/'.$past->id.'/summary', array_replace($body, ['summary' => 'Дубль']))
            ->assertConflict();
        $this->getJson('/api/v1/events/'.$past->id)
            ->assertOk()->assertJsonPath('data.is_past', true)
            ->assertJsonPath('data.summary_eligible', true)
            ->assertJsonPath('data.summary_status', 'draft');
        $this->getJson('/api/v1/events/'.$past->id.'/summary')
            ->assertOk()->assertJsonPath('data.summary.text', 'Початковий текст');
        $this->assertDatabaseCount('event_summaries', 1);
    }

    public function test_standalone_creation_requires_crm_access_and_a_non_future_date(): void
    {
        $this->postJson('/api/v1/event-summaries', [])->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create(['role' => 'editor']), ['crm:access']);
        $this->postJson('/api/v1/event-summaries', [
            'title' => 'Майбутній захід',
            'event_date' => today()->addDay()->toDateString(),
            'summary' => 'Текст',
            'status' => 'draft',
        ])->assertUnprocessable()->assertJsonValidationErrors('event_date');
        $this->assertDatabaseCount('events', 0);
    }

    public static function crmRoles(): array
    {
        return [['admin'], ['editor'], ['content']];
    }

    private function event(User $user, EventStatus $status, mixed $date): Event
    {
        return Event::query()->create([
            'title' => 'Анонс '.$status->value,
            'description' => '',
            'event_date' => $date,
            'status' => $status,
            'user_id' => $user->id,
        ]);
    }
}
