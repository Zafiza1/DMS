<?php

namespace Tests\Feature\Rbac;

use App\Domain\Identity\Auth\TokenIssuer;
use Tests\Feature\Field\Assist\FieldAssistTestCase;

/**
 * T-090, ST-03 last clause (SECURITY-PLAN 11): "the issue route POST /auth/field-assist accepts credentials and no token".
 * The route is public: a Supervisor's credentials in the body are what count. A bearer token, valid or not, neither
 * replaces them nor changes the outcome.
 */
class AssistIssueRouteTest extends FieldAssistTestCase
{
    public function test_credentials_issue_an_assist_token_even_when_a_useless_bearer_token_is_sent(): void
    {
        $this->withToken('0|not-a-real-token')->postJson('/api/v1/auth/field-assist', [
            'username' => $this->supervisor->email, 'password' => self::PASSWORD,
            'device_id' => self::DEVICE, 'previous_user_id' => $this->driver->id,
        ])->assertCreated()->assertJsonStructure(['token']);
    }

    public function test_a_valid_web_token_without_credentials_issues_nothing(): void
    {
        $web = TokenIssuer::issueWeb($this->supervisor, 'office')->plainTextToken;

        $this->app['auth']->forgetGuards();
        $res = $this->withToken($web)->postJson('/api/v1/auth/field-assist', ['device_id' => self::DEVICE, 'previous_user_id' => $this->driver->id]);

        $this->assertContains($res->getStatusCode(), [401, 422], 'a token is no credential for the assist flow');
        $this->assertArrayNotHasKey('token', $res->json() ?? []);
        $this->assertSame(0, $this->supervisor->tokens()->where('abilities', 'like', '%field-assist%')->count());
    }
}
