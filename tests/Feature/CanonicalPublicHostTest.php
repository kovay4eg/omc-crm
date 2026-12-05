<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanonicalPublicHostTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_redirects_from_www_to_the_primary_host(): void
    {
        $this->get('https://www.omc.pl.ua/')
            ->assertStatus(301)
            ->assertHeader('Location', 'https://omc.pl.ua/');
    }

    public function test_public_redirect_preserves_path_and_encoded_query_for_get_and_head(): void
    {
        $url = 'https://www.omc.pl.ua/app?utm_source=share&ref=a%2Fb&ref=two';
        $target = 'https://omc.pl.ua/app?utm_source=share&ref=a%2Fb&ref=two';

        $this->get($url)->assertStatus(301)->assertHeader('Location', $target);
        $this->head($url)->assertStatus(301)->assertHeader('Location', $target);
    }

    public function test_primary_host_and_local_environment_do_not_redirect(): void
    {
        $this->get('https://omc.pl.ua/app')->assertOk();
        $this->get('http://localhost/app', ['X-Forwarded-Host' => 'www.omc.pl.ua'])->assertOk();
    }

    public function test_api_admin_and_non_read_requests_do_not_get_public_redirects(): void
    {
        $this->getJson('https://www.omc.pl.ua/api/register')->assertStatus(405);
        $this->get('https://www.omc.pl.ua/admin/login')->assertOk();
        $this->post('https://www.omc.pl.ua/app')->assertStatus(405);
    }
}
