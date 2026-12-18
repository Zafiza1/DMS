<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

/** A guest calling the API without `Accept: application/json` (a browser tab, curl) gets 401 JSON, not a 500. */
class GuestApiRequestTest extends TestCase
{
    public function test_a_guest_without_a_json_accept_header_gets_401_json(): void
    {
        $response = $this->get('/api/v1/auth/me', ['Accept' => 'text/html']);

        $response->assertUnauthorized();
        $this->assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'));
        $response->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_a_guest_on_an_office_route_gets_401_json(): void
    {
        $this->get('/api/v1/requests')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }
}
