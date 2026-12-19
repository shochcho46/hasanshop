<?php

namespace Modules\Admin\Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Carbon;
use Modules\Report\Tests\Support\ReportFixture;
use Tests\Feature\I18n\I18nTestCase;

/** Bangla i18n: the admin chrome, dashboard, sign-in screens and error pages in Bangla. */
class BanglaAdminTest extends I18nTestCase
{
    use ReportFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function superAdmin(): Admin
    {
        $admin = Admin::factory()->create(['name' => 'Owner Admin']);
        $admin->assignRole('SuperAdmin');

        return $admin;
    }

    public function test_dashboard_renders_in_bangla_with_bangla_digits(): void
    {
        $this->buildFixture();
        $this->at('2026-11-25 10:00:00');

        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.dashboard', ['period' => 'month', 'lang' => 'bn']))
            ->assertOk()
            ->assertSee('<html lang="bn"', false)
            ->assertSee('Hind+Siliguri', false)
            ->assertSee('মোট বিক্রি')
            ->assertSee('নিট লাভ')
            ->assertSee('এই মাস')
            ->assertSee('সাম্প্রতিক অর্ডার')
            ->assertSee('৳২,৫৮০')
            ->assertSee('৳১,০৮০')
            ->assertSee('নভেম্বর')
            ->assertSee('গ্রস লাভ + ডেলিভারি আয় − ডেলিভারি খরচ − অন্যান্য পরিচালন খরচ।')
            ->assertDontSee('Total sales')
            ->assertDontSee('Net profit')
            ->assertDontSee('Recent orders')
            ->assertDontSee('৳2,580');
    }

    public function test_admin_chrome_is_bangla_and_has_the_language_switcher(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('locale-switcher', false)
            ->assertSee(route('locale.switch', 'en'), false)
            ->assertSee('অ্যাডমিন প্যানেল')
            ->assertSee('ক্যাটালগ')
            ->assertSee('ইউজার ও পারমিশন')
            ->assertSee('লগ আউট')
            ->assertSee('সর্বস্বত্ব সংরক্ষিত')
            ->assertDontSee('Back office')
            ->assertDontSee('Sign out')
            ->assertDontSee('All rights reserved');
    }

    public function test_admin_sign_in_and_reset_screens_render_in_bangla(): void
    {
        $this->get(route('adminLogin', ['lang' => 'bn']))->assertOk()
            ->assertSee('<html lang="bn"', false)
            ->assertSee('অ্যাডমিন প্যানেলে সাইন ইন করুন')
            ->assertSee('পাসওয়ার্ড ভুলে গেছেন?')
            ->assertSee('locale-switcher', false)
            ->assertDontSee('Sign in to the back office')
            ->assertDontSee('Keep me signed in');

        $this->get(route('loadForgetMyPass'))->assertOk()
            ->assertSee('রিসেট কোড পাঠান')
            ->assertDontSee('Send reset code');
    }

    public function test_wrong_admin_credentials_flash_is_bangla(): void
    {
        $this->withSession(['locale' => 'bn'])
            ->from(route('adminLogin'))
            ->post(route('adminValidateLogin'), ['email_or_phone' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertSessionHas('message', 'ইমেইল/মোবাইল নম্বর অথবা পাসওয়ার্ড ভুল');
    }

    public function test_404_page_is_bangla(): void
    {
        $this->get('/product/no-such-product?lang=bn')->assertNotFound()
            ->assertSee('পেজটি খুঁজে পাওয়া যাচ্ছে না।')
            ->assertDontSee('This page wandered off.');
    }

    public function test_admin_customers_pages_render_in_bangla(): void
    {
        $customer = User::factory()->create(['name' => 'Rahim Uddin', 'phone' => '01712345678']);

        $this->actingAs($this->superAdmin(), 'admin')->withSession(['locale' => 'bn']);

        $this->get(route('admin.customers.index'))->assertOk()
            ->assertSee('কাস্টমার')
            ->assertSee('Rahim Uddin')
            ->assertSee('01712345678')
            ->assertSee('মোট কেনাকাটা')
            ->assertDontSee('Total spent');

        $this->get(route('admin.customers.show', $customer))->assertOk()
            ->assertSee('সেভ করা ঠিকানা (০)')
            ->assertDontSee('Saved addresses');
    }
}
