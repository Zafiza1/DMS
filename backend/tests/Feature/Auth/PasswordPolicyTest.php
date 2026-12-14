<?php

namespace Tests\Feature\Auth;

use App\Domain\Identity\Auth\PasswordNotContainingEmail;
use App\Domain\Identity\Auth\PasswordNotDenylisted;
use App\Domain\Identity\Auth\PasswordPolicy;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;

/** PC-01: one password rule for every place a password is set (admin create, admin update, change, pending credential). */
class PasswordPolicyTest extends LoginTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private const DENIED = 'pass'.'word12345';

    private function superAdmin(): User
    {
        return $this->account(Role::SUPER_ADMIN, 'root.admin@example.test');
    }

    /** @return array<string, array{string, string}> weak password => expected issue */
    public static function weak(): array
    {
        return [
            'short' => [self::ELEVEN, 'illuminate\validation\rules\password'],
            'denylisted' => ['password12345', 'PASSWORD_TOO_COMMON'],
            'denylisted word with a year' => ['Rahasia202612', 'PASSWORD_TOO_COMMON'],
        ];
    }

    #[DataProvider('weak')]
    public function test_admin_create_refuses_a_weak_password(string $password, string $issue): void
    {
        $res = $this->actingAs($this->superAdmin())->postJson('/api/v1/admin/users', ['name' => 'Budi', 'email' => 'budi.new@example.test', 'password' => $password]);
        $res->assertStatus(422)->assertJsonPath('error.details.0.field', 'password')->assertJsonPath('error.details.0.issue', $issue);
        $this->assertDatabaseMissing('users', ['email' => 'budi.new@example.test']);
    }

    #[DataProvider('weak')]
    public function test_admin_update_refuses_a_weak_password(string $password, string $issue): void
    {
        $target = $this->account(Role::DIST_ADMIN, 'target.user@example.test');
        $res = $this->actingAs($this->superAdmin())->patchJson("/api/v1/admin/users/{$target->id}", ['password' => $password]);
        $res->assertStatus(422)->assertJsonPath('error.details.0.field', 'password')->assertJsonPath('error.details.0.issue', $issue);
        $this->assertTrue(Hash::check(self::PASSWORD, $target->fresh()->password));
    }

    public function test_admin_update_of_a_privileged_target_refuses_before_it_stores_a_pending_credential(): void
    {
        $target = $this->account(Role::MANAGER, 'mgr.target@example.test');
        $this->actingAs($this->superAdmin())->patchJson("/api/v1/admin/users/{$target->id}", ['password' => self::DENIED])
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'PASSWORD_TOO_COMMON');
        $this->assertDatabaseCount('pending_credentials', 0);
    }

    #[DataProvider('weak')]
    public function test_change_password_refuses_a_weak_password(string $password, string $issue): void
    {
        $user = $this->account();
        $this->actingAs($user)->postJson('/api/v1/auth/change-password', ['current_password' => self::PASSWORD, 'password' => $password])
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', $issue);
    }

    public function test_a_good_passphrase_is_accepted_everywhere(): void
    {
        $sa = $this->superAdmin();
        $this->actingAs($sa)->postJson('/api/v1/admin/users', ['name' => 'Budi', 'email' => 'budi.new@example.test', 'password' => self::GOOD_A])->assertCreated();
        $target = $this->account(Role::DIST_ADMIN, 'target.user@example.test');
        $this->actingAs($sa)->patchJson("/api/v1/admin/users/{$target->id}", ['password' => self::GOOD_B])->assertOk();
    }

    public function test_the_rule_set_is_built_in_one_place(): void
    {
        $classes = array_map(fn ($r) => is_object($r) ? $r::class : $r, PasswordPolicy::rules('a@example.test'));
        $this->assertContains(PasswordNotDenylisted::class, $classes);
        $this->assertContains(PasswordNotContainingEmail::class, $classes);
    }

    public function test_denylist_matching_is_case_insensitive_and_strips_trailing_digits_and_symbols(): void
    {
        $rule = new PasswordNotDenylisted;
        foreach (['PassWord12345', 'qwertyuiop123', 'password!!!!!!!!', 'Admin2026!!!!'] as $weak) {
            $this->assertTrue($rule->denied($weak), $weak);
        }
        foreach ([self::GOOD_A, self::PASSWORD, self::GOOD_B] as $ok) {
            $this->assertFalse($rule->denied($ok), $ok);
        }
    }

    public function test_denylist_file_is_a_clean_list(): void
    {
        $lines = file(resource_path('security/password-denylist.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $entries = array_values(array_filter($lines, fn ($l) => $l[0] !== '#'));
        $this->assertGreaterThan(300, count($entries));
        $this->assertSame($entries, array_map('mb_strtolower', array_map('trim', $entries)));
        $this->assertSame($entries, array_values(array_unique($entries)));
    }
}
