<?php

namespace Tests\Feature\Api\V1;

use App\Models\FooterSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PartnerOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_crm_editor_can_reorder_existing_logos_without_providing_storage_paths(): void
    {
        Storage::fake('public');
        $first = UploadedFile::fake()->image('first.png')->store('footer-partners', 'public');
        $second = UploadedFile::fake()->image('second.png')->store('footer-partners', 'public');
        $settings = FooterSetting::query()->create(['partner_logos' => [$first, $second]]);
        Sanctum::actingAs(User::factory()->create(['role' => 'content']));

        $logos = $this->getJson('/api/v1/partners')->assertOk()->json('data');
        $ids = array_column($logos, 'id');

        $this->patchJson('/api/v1/partners/reorder', ['ids' => [$second, $first]])
            ->assertUnprocessable()->assertJsonValidationErrors('ids.0');

        $this->patchJson('/api/v1/partners/reorder', ['ids' => [$ids[1], $ids[0]]])
            ->assertOk()
            ->assertJsonPath('data.0.id', $ids[1])
            ->assertJsonPath('data.1.id', $ids[0]);
        $this->assertSame([$second, $first], $settings->refresh()->partner_logos);
        Storage::disk('public')->assertExists([$first, $second]);

        $this->deleteJson('/api/v1/partners/0?expected_id='.$ids[0])->assertConflict();
        $this->assertSame([$second, $first], $settings->refresh()->partner_logos);

        $this->deleteJson('/api/v1/partners/0?expected_id='.$ids[1])
            ->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson('/api/v1/partners/reorder', ['ids' => $ids])->assertConflict();
        $this->assertSame([$first], $settings->refresh()->partner_logos);
    }

    public function test_logos_use_web_size_and_dimensions_limits(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create(['role' => 'editor']));

        $this->post('/api/v1/partners', [
            'logos' => [UploadedFile::fake()->image('too-large.png', 600, 300)->size(5121)],
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('logos.0');
        $this->post('/api/v1/partners', [
            'logos' => [UploadedFile::fake()->image('too-wide.png', 2501, 300)],
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('logos.0');

        $this->assertDatabaseCount('footer_settings', 0);
    }
}
