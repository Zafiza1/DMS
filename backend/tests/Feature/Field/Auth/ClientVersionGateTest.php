<?php

namespace Tests\Feature\Field\Auth;

/** PC-09 (ST-50): 426 CLIENT_TOO_OLD once the minimum PWA version is raised; it is an update prompt, nothing else changes. */
class ClientVersionGateTest extends FieldAuthTestCase
{
    public function test_no_gate_when_no_minimum_is_set(): void
    {
        $user = $this->driver();

        $this->fieldLogin($user->email)->assertOk();
    }

    public function test_old_missing_or_unreadable_versions_get_426_on_login_and_field_routes(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);
        config(['field.min_client_version' => '1.4.0']);

        foreach (['1.3.9', '0.9', 'garbage', ''] as $version) {
            $headers = $version === '' ? [] : ['X-Client-Version' => $version];
            $this->fieldLogin($user->email, self::PASSWORD, self::DEVICE, [], $headers)
                ->assertStatus(426)->assertJsonPath('error.code', 'CLIENT_TOO_OLD');
        }
        $this->app['auth']->forgetGuards();
        $this->json('GET', '/api/v1/field/session', [], ['Authorization' => 'Bearer '.$token, 'X-Device-Id' => self::DEVICE, 'X-Client-Version' => '1.3.9'])
            ->assertStatus(426)->assertJsonPath('error.code', 'CLIENT_TOO_OLD');
    }

    public function test_current_versions_pass_and_the_token_survives_the_prompt(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);
        config(['field.min_client_version' => '1.4.0']);

        foreach (['1.4.0', '1.4.1', '2.0', '1.10.0'] as $version) {
            $this->app['auth']->forgetGuards();
            $this->json('GET', '/api/v1/field/session', [], ['Authorization' => 'Bearer '.$token, 'X-Device-Id' => self::DEVICE, 'X-Client-Version' => $version])->assertOk();
        }
        $this->fieldLogin($user->email, self::PASSWORD, self::DEVICE, [], ['X-Client-Version' => '1.4.0'])->assertOk();
    }

    public function test_the_office_login_and_routes_are_not_gated(): void
    {
        config(['field.min_client_version' => '9.9.9']);
        [, $web] = $this->webToken();

        $this->api($web, 'GET', '/auth/me', null)->assertOk();
    }
}
