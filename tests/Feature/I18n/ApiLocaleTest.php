<?php

namespace Tests\Feature\I18n;

use Modules\Setting\Services\SettingService;

class ApiLocaleTest extends I18nTestCase
{
    public function test_accept_language_bn_returns_bangla_validation_messages(): void
    {
        $response = $this->withHeader('Accept-Language', 'bn-BD,bn;q=0.9,en;q=0.5')
            ->postJson('/api/v1/auth/register', []);

        $response->assertStatus(422)
            ->assertHeader('Content-Language', 'bn')
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'দেওয়া তথ্যে ভুল আছে');

        $this->assertStringContainsString('দিতে হবে', $response->json('errors.name.0'));
    }

    public function test_other_languages_fall_back_to_english(): void
    {
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')
            ->postJson('/api/v1/auth/register', [])
            ->assertStatus(422)
            ->assertHeader('Content-Language', 'en')
            ->assertJsonPath('message', 'Validation failed');
    }

    public function test_without_header_the_default_setting_applies(): void
    {
        // The test client sends "Accept-Language: en-us" by default; an app without the header sends none.
        $this->withHeader('Accept-Language', '');

        $this->getJson('/api/v1/settings/public')->assertHeader('Content-Language', 'en');

        app(SettingService::class)->set('general', 'default_locale', 'bn');

        $this->getJson('/api/v1/settings/public')
            ->assertHeader('Content-Language', 'bn')
            ->assertJsonPath('data.locale.default', 'bn');
    }
}
