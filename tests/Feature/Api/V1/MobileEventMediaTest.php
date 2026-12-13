<?php

namespace Tests\Feature\Api\V1;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileEventMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_multipart_cover_replacement_and_json_removal_preserve_event_and_poster(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['role' => 'editor']);
        $shared = 'events/shared.jpg';
        $disk->put($shared, 'original poster');

        $event = Event::query()->create([
            'title' => 'Перенесений захід',
            'description' => 'Опис',
            'event_date' => now()->addDay(),
            'status' => EventStatus::Rescheduled,
            'image' => $shared,
            'smm_image' => $shared,
            'smm_title' => 'Незмінний заголовок',
            'user_id' => $user->id,
            'has_registration_button' => false,
            'registration_type' => 'none',
        ]);
        $date = $event->event_date->toIso8601String();
        Sanctum::actingAs($user, ['crm:access']);

        $this->post('/api/v1/events/'.$event->id, [
            '_method' => 'PATCH',
            'smm_description' => 'Новий короткий опис',
            'smm_image' => UploadedFile::fake()->image('cover.png'),
            'has_registration_button' => '0',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.event_date', $date)
            ->assertJsonPath('data.status', 'rescheduled')
            ->assertJsonPath('data.smm.title', 'Незмінний заголовок')
            ->assertJsonPath('data.smm.description', 'Новий короткий опис');

        $event->refresh();
        $this->assertSame($shared, $event->image);
        $this->assertNotSame($shared, $event->smm_image);
        $disk->assertExists([$shared, $event->smm_image]);

        $this->patchJson('/api/v1/events/'.$event->id, ['remove_smm_image' => true])
            ->assertOk()
            ->assertJsonPath('data.smm.image_url', null)
            ->assertJsonPath('data.smm.title', 'Незмінний заголовок');
        $this->assertSame($shared, $event->fresh()->image);
        $disk->assertExists($shared);
    }
}
