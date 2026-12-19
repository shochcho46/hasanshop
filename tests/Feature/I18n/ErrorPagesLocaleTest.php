<?php

namespace Tests\Feature\I18n;

use App\Support\Localization;
use Illuminate\Support\Facades\Route;
use Modules\Report\Database\Seeders\ExpenseCategorySeeder;
use Modules\Report\Models\ExpenseCategory;

/**
 * Bangla i18n fix round: error pages for requests that never reach SetLocale / SetApiLocale
 * (unmatched URLs, middleware errors) still use the visitor's language.
 */
class ErrorPagesLocaleTest extends I18nTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Outside the web group, like an unmatched URL or an error thrown before SetLocale.
        Route::get('/_i18n-abort/{status}', fn (int $status) => abort($status));
    }

    public function test_unmatched_url_404_follows_the_encrypted_locale_cookie(): void
    {
        $this->withCookie(Localization::COOKIE, 'bn')
            ->get('/no-such-page-xyz')
            ->assertNotFound()
            ->assertSee('<html lang="bn"', false)
            ->assertSee(__('admin::errors.not_found_heading', [], 'bn'))
            ->assertDontSee('This page wandered off.');
    }

    public function test_unmatched_url_404_honours_the_lang_query(): void
    {
        $this->get('/no-such-page-xyz?lang=bn')
            ->assertNotFound()
            ->assertSee('<html lang="bn"', false)
            ->assertSee(__('admin::errors.not_found_title', [], 'bn'));
    }

    public function test_unmatched_url_404_is_english_by_default(): void
    {
        $this->get('/no-such-page-xyz')
            ->assertNotFound()
            ->assertSee('<html lang="en"', false)
            ->assertSee('This page wandered off.');
    }

    public function test_a_tampered_locale_cookie_is_ignored(): void
    {
        $this->withUnencryptedCookie(Localization::COOKIE, 'garbage')
            ->get('/no-such-page-xyz')
            ->assertNotFound()
            ->assertSee('<html lang="en"', false);
    }

    public function test_api_unknown_route_follows_accept_language(): void
    {
        $this->withHeader('Accept-Language', 'bn')
            ->getJson('/api/v1/nope')
            ->assertNotFound()
            ->assertHeader('Content-Language', 'bn')
            ->assertJson(['success' => false, 'message' => __('api.not_found', [], 'bn')]);

        $this->withHeader('Accept-Language', 'en')
            ->getJson('/api/v1/nope')
            ->assertNotFound()
            ->assertHeader('Content-Language', 'en')
            ->assertJson(['message' => __('api.not_found', [], 'en')]);
    }

    public function test_translated_419_403_429_503_and_generic_4xx_pages(): void
    {
        foreach ([419 => 'expired', 403 => 'forbidden', 429 => 'too_many', 503 => 'unavailable', 405 => 'client'] as $status => $key) {
            $this->withCookie(Localization::COOKIE, 'bn')
                ->get('/_i18n-abort/'.$status)
                ->assertStatus($status)
                ->assertSee('<html lang="bn"', false)
                ->assertSee(__("admin::errors.{$key}_heading", [], 'bn'));

            $this->withCookie(Localization::COOKIE, 'en')
                ->get('/_i18n-abort/'.$status)
                ->assertStatus($status)
                ->assertSee('<html lang="en"', false)
                ->assertSee(__("admin::errors.{$key}_heading", [], 'en'));
        }
    }

    public function test_default_expense_categories_show_in_the_admin_language(): void
    {
        ExpenseCategorySeeder::seedDefaults();
        $courier = ExpenseCategory::bySlug('courier');

        app()->setLocale('bn');
        $this->assertSame('কুরিয়ার', $courier->display_name);

        app()->setLocale('en');
        $this->assertSame('Courier', $courier->display_name);

        // Once the owner renames it, the stored name is shown as typed.
        $courier->update(['name' => 'Pathao delivery']);
        app()->setLocale('bn');
        $this->assertSame('Pathao delivery', $courier->fresh()->display_name);
        app()->setLocale('en');
    }
}
