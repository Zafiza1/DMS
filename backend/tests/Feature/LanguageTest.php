<?php

namespace Tests\Feature;

use App\Support\Language\Language;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** The server answers in the language of the screen: `X-DMS-Language: en` gives English, anything else Indonesian. */
class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_message_follows_the_header(): void
    {
        $login = ['email' => 'nobody@example.test', 'password' => 'wrong-password'];

        $this->postJson('/api/v1/auth/login', $login)->assertJsonPath('error.details.0.message', 'Email atau kata sandi salah');
        $this->postJson('/api/v1/auth/login', $login, [Language::HEADER => 'en'])->assertJsonPath('error.details.0.message', 'Wrong email or password');
        $this->postJson('/api/v1/auth/login', $login, [Language::HEADER => 'fr'])->assertJsonPath('error.details.0.message', 'Email atau kata sandi salah');
    }

    public function test_validation_message_follows_the_header(): void
    {
        $this->assertStringContainsString('wajib diisi', $this->postJson('/api/v1/auth/login', [])->assertUnprocessable()->getContent());
        $this->assertStringContainsString('field is required', $this->postJson('/api/v1/auth/login', [], [Language::HEADER => 'en'])->assertUnprocessable()->getContent());
    }

    public function test_an_indonesian_message_never_shows_a_field_key(): void
    {
        app()->setLocale('id');
        $errors = Validator::make(['items' => [['qty' => 'x']]], ['items.*.qty' => 'numeric', 'items.*.uom' => 'required', 'some_new_field' => 'required'])->errors();

        $this->assertSame('Jumlah harus berupa angka.', $errors->first('items.0.qty'));
        $this->assertSame('Satuan wajib diisi.', $errors->first('items.0.uom'));
        $this->assertSame('Isian ini wajib diisi.', $errors->first('some_new_field'));
    }

    public function test_both_languages_hold_the_same_texts(): void
    {
        foreach (['errors', 'notifications', 'terms'] as $file) {
            $indonesian = require base_path("lang/id/{$file}.php");
            $english = require base_path("lang/en/{$file}.php");
            $this->assertSame(array_keys($indonesian), array_keys($english), $file);
            foreach ($indonesian['events'] ?? $indonesian as $key => $text) {
                $this->assertEqualsCanonicalizing($this->placeholders($text), $this->placeholders(($english['events'] ?? $english)[$key]), "{$file}.{$key}");
            }
        }
    }

    /** @return list<string> */
    private function placeholders(string $text): array
    {
        preg_match_all('/:[a-z]+/', $text, $found);

        return $found[0];
    }
}
