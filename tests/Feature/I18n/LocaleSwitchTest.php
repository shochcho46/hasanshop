<?php

namespace Tests\Feature\I18n;

use App\Models\Admin;
use App\Models\User;
use App\Support\Localization;
use Illuminate\Support\Facades\Route;
use Modules\Setting\Services\SettingService;

class LocaleSwitchTest extends I18nTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A tiny page in the web group that reports the locale the middleware chose.
        Route::middleware('web')->get('/_i18n-probe', fn () => app()->getLocale().'|'.money('1200.00').'|'.view()->shared('currentLocale'));
        Route::middleware('web')->get('/admin/_i18n-probe', fn () => app()->getLocale());
    }

    public function test_default_is_english(): void
    {
        $this->get('/_i18n-probe')->assertOk()->assertSee('en|৳1,200|en', false);
    }

    public function test_switch_route_stores_session_cookie_and_redirects_back(): void
    {
        $this->from(url('/_i18n-probe?page=2&lang=en'))
            ->get(route('locale.switch', 'bn'))
            ->assertRedirect(url('/_i18n-probe?page=2'))
            ->assertSessionHas(Localization::SESSION_KEY, 'bn')
            ->assertCookie(Localization::COOKIE, 'bn');

        $this->get('/_i18n-probe')->assertSee('bn|৳১,২০০|bn', false);
    }

    public function test_switch_saves_the_signed_in_customers_locale(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('locale.switch', 'bn'))->assertRedirect();

        $this->assertSame('bn', $user->fresh()->locale);
        $this->assertSame('bn', $user->fresh()->preferredLocale());
    }

    public function test_switch_saves_the_signed_in_admins_locale(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')->get(route('locale.switch', 'bn'))->assertRedirect();

        $this->assertSame('bn', $admin->fresh()->locale);
    }

    public function test_saved_user_locale_applies_on_a_new_session(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['locale' => 'bn'])->save();

        $this->actingAs($user)->get('/_i18n-probe')->assertSee('bn|', false);
    }

    public function test_saved_admin_locale_applies_on_admin_pages(): void
    {
        $admin = Admin::factory()->create();
        $admin->forceFill(['locale' => 'bn'])->save();

        $this->actingAs($admin, 'admin')->get('/admin/_i18n-probe')->assertSee('bn');
    }

    public function test_unsupported_locale_is_404(): void
    {
        $this->get('/locale/fr')->assertNotFound();
    }

    public function test_foreign_referrer_is_not_followed(): void
    {
        $this->withHeader('referer', 'https://evil.example/phish')
            ->get(route('locale.switch', 'bn'))
            ->assertRedirect(route('home'));

        $this->withHeader('referer', '//evil.example/phish')
            ->get(route('locale.switch', 'bn'))
            ->assertRedirect(route('home'));
    }

    public function test_relative_previous_url_is_followed(): void
    {
        $this->from('/shop?sort=new')->get(route('locale.switch', 'en'))->assertRedirect(url('/shop?sort=new'));
    }

    public function test_lang_query_switches_and_persists(): void
    {
        $this->get('/_i18n-probe?lang=bn')
            ->assertSee('bn|৳১,২০০', false)
            ->assertSessionHas(Localization::SESSION_KEY, 'bn')
            ->assertCookie(Localization::COOKIE, 'bn');

        $this->get('/_i18n-probe')->assertSee('bn|', false);

        $this->get('/_i18n-probe?lang=en')->assertSee('en|৳1,200', false);
    }

    public function test_unsupported_lang_query_is_ignored(): void
    {
        $this->get('/_i18n-probe?lang=fr')->assertSee('en|', false)->assertSessionMissing(Localization::SESSION_KEY);
    }

    public function test_cookie_is_used_when_there_is_no_session_choice(): void
    {
        $this->withCookie(Localization::COOKIE, 'bn')->get('/_i18n-probe')->assertSee('bn|', false);
    }

    public function test_default_language_setting_is_respected(): void
    {
        app(SettingService::class)->set('general', 'default_locale', 'bn');

        $this->get('/_i18n-probe')->assertSee('bn|', false);

        // A visitor's own choice still wins over the default.
        $this->get('/_i18n-probe?lang=en')->assertSee('en|', false);
    }

    public function test_switcher_component_renders_links(): void
    {
        $html = (string) $this->blade('<x-locale-switcher />');

        $this->assertStringContainsString(route('locale.switch', 'bn'), $html);
        $this->assertStringContainsString('বাংলা', $html);
        $this->assertStringContainsString('aria-current="true"', $html);

        $toggle = (string) $this->blade('<x-locale-switcher variant="toggle" />');
        $this->assertStringContainsString('বাংলা', $toggle);
        $this->assertStringNotContainsString('>English<', $toggle);
    }
}
