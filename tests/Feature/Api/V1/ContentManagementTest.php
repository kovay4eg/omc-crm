<?php

namespace Tests\Feature\Api\V1;

use App\Enums\EventStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Event;
use App\Models\HomepageSetting;
use App\Models\MediaArchive;
use App\Models\Position;
use App\Models\Report;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_homepage_settings_with_media(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->post('/api/v1/homepage-settings', [
            'contact_address' => 'м. Полтава',
            'contact_email' => 'info@example.com',
            'instagram_enabled' => '1',
            'instagram_url' => 'https://instagram.com/example',
            'logo_file' => UploadedFile::fake()->image('logo.png', 800, 800),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.contact_address', 'м. Полтава')
            ->assertJsonPath('data.socials.instagram.enabled', true);

        $settings = HomepageSetting::query()->firstOrFail();
        Storage::disk('public')->assertExists($settings->logo);
        $this->assertDatabaseHas('system_logs', ['action' => 'update_homepage_settings']);
    }

    public function test_non_admin_can_read_but_cannot_update_homepage_settings(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'editor']));

        $this->getJson('/api/v1/homepage-settings')->assertOk();
        $this->postJson('/api/v1/homepage-settings', ['contact_address' => 'Зміна'])->assertForbidden();
    }

    public function test_admin_can_manage_team_and_editor_cannot(): void
    {
        Storage::fake('public');
        $position = Position::query()->create(['name' => 'Координатор']);
        $department = Department::query()->create(['name' => 'Програми']);
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $response = $this->post('/api/v1/team', [
            'first_name' => 'Олена',
            'last_name' => 'Петренко',
            'position_id' => $position->id,
            'department_id' => $department->id,
            'photo_file' => UploadedFile::fake()->image('employee.jpg', 600, 800),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('data.full_name', 'Петренко Олена');
        $employee = Employee::query()->firstOrFail();
        Storage::disk('public')->assertExists($employee->photo);

        $this->getJson('/api/v1/team')->assertOk()->assertJsonPath('data.0.position.name', 'Координатор');

        Sanctum::actingAs(User::factory()->create(['role' => 'editor']));
        $this->deleteJson('/api/v1/team/'.$employee->id)->assertForbidden();
    }

    public function test_admin_can_replace_and_remove_the_overall_team_photo(): void
    {
        Storage::fake('public');
        $oldBanner = UploadedFile::fake()->image('old-banner.jpg', 1600, 900)->store('team', 'public');
        $settings = SiteSetting::query()->create(['team_banner' => $oldBanner]);
        $previousBanner = $settings->refresh()->team_banner;
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->post('/api/v1/team/banner', [
            'banner' => UploadedFile::fake()->image('new-banner.jpg', 1600, 900)->size(15360),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.team_banner_url', fn ($url) => str_contains($url, '/media/team/'));

        $newBanner = $settings->refresh()->team_banner;
        $this->assertNotNull($newBanner);
        $this->assertNotSame($oldBanner, $newBanner);
        Storage::disk('public')->assertExists($newBanner);
        Storage::disk('public')->assertExists([$oldBanner, $previousBanner]);
        $this->assertDatabaseHas('media_archives', ['original_path' => $previousBanner, 'reason' => 'replaced']);
        $this->assertDatabaseHas('system_logs', ['action' => 'update_team_banner']);

        $this->postJson('/api/v1/team/banner', ['remove_banner' => true])
            ->assertOk()
            ->assertJsonPath('data.team_banner_url', null);
        Storage::disk('public')->assertExists($newBanner);
        $this->assertDatabaseHas('media_archives', [
            'original_path' => $newBanner,
            'reason' => 'replaced',
            'status' => MediaArchive::STATUS_PENDING,
        ]);
        $this->assertNull($settings->refresh()->team_banner);
    }

    public function test_team_photo_upload_enforces_permissions_type_and_size(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create(['role' => 'editor']));
        $this->post('/api/v1/team/banner', [
            'banner' => UploadedFile::fake()->image('banner.jpg', 1600, 900),
        ], ['Accept' => 'application/json'])->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/api/v1/team/banner', [
            'banner' => UploadedFile::fake()->create('banner.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('banner');
        $this->post('/api/v1/team/banner', [
            'banner' => UploadedFile::fake()->image('banner.jpg', 1600, 900)->size(25601),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('banner');
    }

    public function test_crm_user_can_create_summary_upload_gallery_and_delete_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'content']);
        $event = Event::query()->create([
            'title' => 'Молодіжний форум',
            'description' => 'Опис',
            'event_date' => today()->subDay(),
            'status' => EventStatus::Published->value,
            'has_registration_button' => false,
            'registration_type' => 'none',
            'show_available_slots' => true,
            'user_id' => $user->id,
        ]);
        Sanctum::actingAs($user);

        $response = $this->post('/api/v1/events/'.$event->id.'/summary', [
            'summary' => 'Захід успішно відбувся.',
            'status' => 'published',
            'images' => [UploadedFile::fake()->image('gallery.jpg', 1200, 800)],
        ], ['Accept' => 'application/json']);

        $response
            ->assertOk()
            ->assertJsonPath('data.summary.status', 'published')
            ->assertJsonCount(1, 'data.summary.images');

        $summary = $event->summary()->with('images')->firstOrFail();
        Storage::disk('public')->assertExists($summary->images->first()->image);
        $this->assertDatabaseHas('event_summary_histories', ['action' => 'created', 'user_id' => $user->id]);

        $this->deleteJson('/api/v1/event-summary-images/'.$summary->images->first()->id)
            ->assertOk();
        $this->assertDatabaseCount('event_summary_images', 0);
    }

    public function test_crm_user_can_manage_reports_with_files(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create(['role' => 'editor']));

        $response = $this->post('/api/v1/content-documents/reports', [
            'title' => 'Річний звіт',
            'year' => 2026,
            'file' => UploadedFile::fake()->create('report.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $response
            ->assertCreated()
            ->assertJsonPath('data.title', 'Річний звіт')
            ->assertJsonPath('data.year', 2026);

        $report = Report::query()->firstOrFail();
        Storage::disk('public')->assertExists($report->file);
        $this->getJson('/api/v1/content-documents/reports')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Річний звіт');
        $this->deleteJson('/api/v1/content-documents/reports/'.$report->id)
            ->assertOk();
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_crm_user_can_add_and_remove_partner_logo(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create(['role' => 'content']));

        $this->post('/api/v1/partners', [
            'logos' => [UploadedFile::fake()->image('partner.png', 600, 300)],
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson('/api/v1/partners/0')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('system_logs', ['action' => 'update_footer_partners']);
    }
}
