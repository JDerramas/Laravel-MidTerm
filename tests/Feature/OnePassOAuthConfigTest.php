<?php

namespace Tests\Feature;

use Tests\TestCase;

class OnePassOAuthConfigTest extends TestCase
{
    public function test_oauth_redirect_uses_configured_redirect_uri_not_raw_env(): void
    {
        config([
            'services.onepass.client_id' => 'test_client_id',
            'services.onepass.client_secret' => 'test_client_secret',
            'services.onepass.issuer_url' => 'https://onepass-gdbe.onrender.com',
            'services.onepass.redirect_uri' => 'https://laravel-midterm-8n2y.onrender.com/oauth/callback',
        ]);

        $response = $this->get('/oauth/login');

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://onepass-gdbe.onrender.com/oauth/authorize?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame('test_client_id', $query['client_id'] ?? null);
        $this->assertSame('https://laravel-midterm-8n2y.onrender.com/oauth/callback', $query['redirect_uri'] ?? null);
        $this->assertSame('openid profile email student_id', $query['scope'] ?? null);
    }

    public function test_oauth_redirect_fails_closed_when_credentials_missing(): void
    {
        config([
            'services.onepass.client_id' => null,
            'services.onepass.client_secret' => null,
        ]);

        $response = $this->get('/oauth/login');

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('error', 'OnePass sign-in is not configured on this server. Please contact the ICS council.');
    }

    public function test_legal_pages_are_accessible(): void
    {
        $this->get('/privacy')->assertOk();
        $this->get('/terms')->assertOk();
    }
}
