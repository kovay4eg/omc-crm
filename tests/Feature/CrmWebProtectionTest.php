<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Mechanisms\HandleRequests\RequireLivewireHeaders;
use Tests\TestCase;

class CrmWebProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_is_not_embeddable_or_cacheable(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; object-src 'none'; base-uri 'self'");
    }

    public function test_livewire_update_preserves_session_and_request_guards_and_has_its_own_budget(): void
    {
        $routes = app('router')->getRoutes();
        $active = $routes->getByName('omc-livewire.update');

        $this->assertNotNull($active);
        $this->assertContains('web', $active->gatherMiddleware());
        $this->assertContains('throttle:120,1,crm-livewire:', $active->gatherMiddleware());
        $this->assertContains(RequireLivewireHeaders::class, $active->gatherMiddleware());
        $this->assertSame(1024 * 1024, config('livewire.payload.max_size'));
    }
}
