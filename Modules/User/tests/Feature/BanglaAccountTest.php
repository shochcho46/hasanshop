<?php

namespace Modules\User\Tests\Feature;

use App\Mail\ForgetPassMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\User\Models\CustomerAddress;
use Tests\Feature\I18n\I18nTestCase;

/** Bangla i18n: the customer account area, the customer auth pages and their messages in Bangla. */
class BanglaAccountTest extends I18nTestCase
{
    use OrderTestHelpers;

    public function test_account_overview_and_orders_render_in_bangla_with_bangla_digits(): void
    {
        $user = User::factory()->create(['name' => 'Sadia Islam', 'phone' => '01712345678']);
        CustomerAddress::factory()->for($user)->default()->create(['label' => 'Office', 'zone' => 'inside_dhaka']);
        $order = $this->placeOrder([[$this->product('1000.00', '800.00'), 2]], [], $user);

        $this->actingAs($user)->withSession(['locale' => 'bn']);

        $this->get(route('account.dashboard'))->assertOk()
            ->assertSee('<html lang="bn"', false)
            ->assertSee('সারসংক্ষেপ')
            ->assertSee('সর্বশেষ অর্ডার')
            ->assertSee('দ্রুত কাজ')
            ->assertSee('ডিফল্ট ঠিকানা')
            ->assertSee('অফিস')
            ->assertSee('ঢাকার ভেতরে')
            ->assertSee($order->order_number)
            ->assertSee('01712345678')
            ->assertDontSee('Latest order')
            ->assertDontSee('Quick actions')
            ->assertDontSee('Default address');

        $this->get(route('account.orders.index'))->assertOk()
            ->assertSee('আমার অর্ডার')
            ->assertSee('বিস্তারিত দেখুন')
            ->assertDontSee('View details');

        $this->get(route('account.orders.show', $order->order_number))->assertOk()
            ->assertSee('সাবটোটাল')
            ->assertSee('ডেলিভারি চার্জ')
            ->assertSee('৳১,৬০০')
            ->assertSee('২ × ৳৮০০')
            ->assertSee($order->order_number)
            ->assertDontSee('Subtotal')
            ->assertDontSee('Delivery fee');
    }

    public function test_address_form_profile_password_and_phone_pages_render_in_bangla(): void
    {
        $user = User::factory()->create(['phone' => '01812345678']);
        $this->actingAs($user)->withSession(['locale' => 'bn']);

        $this->get(route('account.addresses.index'))->assertOk()
            ->assertSee('এখনো কোনো ঠিকানা সেভ করা নেই।')
            ->assertDontSee('No saved addresses yet.');

        $this->get(route('account.addresses.create'))->assertOk()
            ->assertSee('প্রাপকের নাম')
            ->assertSee('বাসা')
            ->assertSee('ঢাকার বাইরে')
            ->assertSee('value="Home"', false)
            ->assertSee('value="outside_dhaka"', false)
            ->assertDontSee('Recipient name');

        $this->get(route('account.profile.edit'))->assertOk()
            ->assertSee('প্রোফাইল সেভ করুন')
            ->assertSee('value="01812345678"', false)
            ->assertDontSee('Save profile');

        $this->get(route('account.password.edit'))->assertOk()
            ->assertSee('বর্তমান পাসওয়ার্ড')
            ->assertDontSee('Current password');

        $this->get(route('account.phone.show'))->assertOk()
            ->assertSee('মোবাইল ভেরিফিকেশন')
            ->assertDontSee('Mobile verification');
    }

    public function test_account_flash_and_validation_messages_are_bangla(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['locale' => 'bn']);

        $this->post(route('account.addresses.store'), [
            'label' => 'Home',
            'recipient_name' => 'Rahim Uddin',
            'phone' => '12345',
            'address_line' => 'House 1, Road 2, Dhanmondi',
        ])->assertSessionHasErrors(['phone' => 'সঠিক বাংলাদেশি মোবাইল নম্বর দিন (01XXXXXXXXX)।']);

        $this->post(route('account.addresses.store'), [
            'label' => 'Home',
            'recipient_name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'address_line' => 'House 1, Road 2, Dhanmondi',
        ])->assertRedirect(route('account.addresses.index'))
            ->assertSessionHas('message', 'ঠিকানা সেভ হয়েছে।');
    }

    public function test_customer_auth_pages_render_in_bangla(): void
    {
        $this->get(route('login', ['lang' => 'bn']))->assertOk()
            ->assertSee('আবার স্বাগতম')
            ->assertSee('মোবাইল নম্বর বা ইমেইল')
            ->assertSee('placeholder="01XXXXXXXXX"', false)
            ->assertDontSee('Welcome back')
            ->assertDontSee('Remember me');

        $this->get(route('registration'))->assertOk()
            ->assertSee('আপনার অ্যাকাউন্ট খুলুন')
            ->assertSee('কমপক্ষে ৮ অক্ষর।')
            ->assertDontSee('Create your account');

        $this->get(route('forgetMyPass'))->assertOk()
            ->assertSee('পাসওয়ার্ড ভুলে গেছেন?')
            ->assertDontSee('Forgot your password?');
    }

    public function test_wrong_login_shows_the_bangla_message(): void
    {
        User::factory()->create(['phone' => '01712345678']);

        $this->withSession(['locale' => 'bn'])
            ->from(route('login'))
            ->post(route('loginCheck'), ['email_or_phone' => '01712345678', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email_or_phone' => 'মোবাইল নম্বর/ইমেইল অথবা পাসওয়ার্ড মেলেনি।']);
    }

    public function test_reset_code_mail_goes_out_in_the_visitors_language(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'sadia@example.com']);

        $this->withSession(['locale' => 'bn'])
            ->post(route('searchUser'), ['email_or_phone' => 'sadia@example.com'])
            ->assertRedirect(route('userOtpLoad'));

        $this->withSession(['locale' => 'bn'])->get(route('userOtpLoad'))->assertOk()
            ->assertSee('কোডটি দিন')
            ->assertDontSee('Enter your code');

        Mail::assertQueued(ForgetPassMail::class, function (ForgetPassMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->locale === 'bn'
                && str_starts_with($mail->messageContent, 'আপনার পাসওয়ার্ড রিসেট কোড: ');
        });
    }

    public function test_english_stays_the_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('account.dashboard'))->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Quick actions')
            ->assertDontSee('দ্রুত কাজ');
    }
}
