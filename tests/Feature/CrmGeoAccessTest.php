<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmGeoAccessTest extends TestCase
{
    use RefreshDatabase;

    private const EDGE_TOKEN = 'synthetic-test-token-with-minimum-length';

    public function test_public_content_is_not_geo_restricted(): void
    {
        config(['crm_geo.enabled' => true]);

        $this->get('/privacy-policy')->assertOk();
        $this->get('/up')->assertOk();
    }

    public function test_crm_is_still_protected_by_login_and_token_auth_inside_allowed_regions(): void
    {
        $this->configureTrustedEdge();

        foreach (['UA', 'GB', 'DE'] as $country) {
            $this->get('/admin/login', $this->edgeHeaders($country))->assertOk();
            $this->getJson('/api/v1/dashboard', $this->edgeHeaders($country))->assertUnauthorized();
        }
    }

    public function test_crm_denies_disallowed_or_unknown_countries_and_unverified_ingress(): void
    {
        $this->configureTrustedEdge();

        foreach (['RU', 'BY', 'IR', 'PK', 'IN', 'KP', 'CN', 'US', 'XX'] as $country) {
            $this->get('/admin/login', $this->edgeHeaders($country))->assertForbidden();
        }

        $this->get('/admin/login', ['CF-IPCountry' => 'UA'])->assertForbidden();
        $this->get('/admin/login', ['X-OMC-Edge-Token' => self::EDGE_TOKEN])->assertForbidden();
        $this->getJson('/api/v1/dashboard', $this->edgeHeaders('US'))->assertForbidden();
        $this->post('/livewire-test/update', [], $this->edgeHeaders('US'))->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.123'])
            ->get('/admin/login', $this->edgeHeaders('UA'))->assertForbidden();
    }

    public function test_enabling_enforcement_with_missing_or_short_secret_fails_closed(): void
    {
        $this->configureTrustedEdge();
        config(['crm_geo.edge_secret' => 'short']);

        $this->get('/admin/login', ['CF-IPCountry' => 'UA', 'X-OMC-Edge-Token' => 'short'])->assertForbidden();
    }

    private function configureTrustedEdge(): void
    {
        config([
            'crm_geo.enabled' => true,
            'crm_geo.proxy_cidrs' => ['198.51.100.0/24'],
            'crm_geo.edge_secret' => self::EDGE_TOKEN,
        ]);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10']);
    }

    private function edgeHeaders(string $country): array
    {
        return ['CF-IPCountry' => $country, 'X-OMC-Edge-Token' => self::EDGE_TOKEN];
    }
}
