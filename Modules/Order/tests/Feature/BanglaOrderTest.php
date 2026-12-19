<?php

namespace Modules\Order\Tests\Feature;

use App\Jobs\SendSmsJob;
use App\Models\Admin;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Queue;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentMethod;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Tests\Feature\I18n\I18nTestCase;

/**
 * Bangla i18n for the Order module: checkout, success and tracking pages, the admin order screens, print
 * views, CSV headers, enum labels and the customer SMS. Order numbers, SKUs, phones and inputs stay in English digits.
 */
class BanglaOrderTest extends I18nTestCase
{
    use OrderTestHelpers;

    private function admin(array $permissions = ['orders.view', 'orders.update', 'orders.cancel', 'orders.export']): Admin
    {
        $this->seed(PermissionSeeder::class);
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    public function test_enum_and_zone_labels_follow_the_locale(): void
    {
        $this->assertSame('Pending', OrderStatus::Pending->label());
        $this->assertSame('Payment pending', PaymentStatus::Pending->label());

        App::setLocale('bn');

        $this->assertSame('পেন্ডিং', OrderStatus::Pending->label());
        $this->assertSame('ডেলিভারি হয়েছে', OrderStatus::Delivered->label());
        $this->assertSame('অপরিশোধিত', PaymentStatus::Unpaid->label());
        $this->assertSame('ক্যাশ অন ডেলিভারি', PaymentMethod::labelFor('cod'));
        $this->assertSame('পেন্ডিং', OrderStatus::options()['pending']);

        $order = $this->placeOrder([[$this->product(), 1]]);
        $order->delivery_zone = 'outside_dhaka';
        $this->assertSame('ঢাকার বাইরে', $order->zoneLabel());
    }

    private function bnDigits(string $value): string
    {
        return strtr($value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }

    public function test_checkout_page_in_bangla(): void
    {
        $product = $this->product('1000.00', '800.00', 10);
        $product->update(['name_bn' => 'টেবিল ল্যাম্প']);
        $this->setting('delivery', 'default_fee', '80');

        $this->withSession(['locale' => 'bn']);
        $this->addToSessionCart($product, 2);

        $this->get(route('shop.checkout'))
            ->assertOk()
            ->assertSee('চেকআউট')
            ->assertSee('পুরো নাম')
            ->assertSee('মোবাইল নম্বর')
            ->assertSee('অর্ডার করুন')
            ->assertSee('টেবিল ল্যাম্প')
            ->assertSee('৳১,৬৮০')          // 1600 + 80 delivery
            ->assertSee('ক্যাশ অন ডেলিভারি')
            ->assertSee('placeholder="01XXXXXXXXX"', false)
            ->assertDontSee('Place order')
            ->assertDontSee('Full name')
            ->assertDontSee('Delivery details');
    }

    public function test_checkout_validation_messages_in_bangla(): void
    {
        $product = $this->product();
        $this->withSession(['locale' => 'bn']);
        $this->addToSessionCart($product);

        $this->from(route('shop.checkout'))
            ->post(route('shop.checkout.store'), $this->checkoutPayload(['name' => '', 'phone' => '123']))
            ->assertRedirect(route('shop.checkout'))
            ->assertSessionHasErrors(['name', 'phone']);

        $this->get(route('shop.checkout'))
            ->assertOk()
            ->assertSee('চিহ্নিত ঘরগুলো আরেকবার দেখুন।')
            ->assertDontSee('Please check the highlighted');
    }

    public function test_success_and_tracking_pages_in_bangla_keep_order_number_in_english(): void
    {
        $order = $this->placeOrder([[$this->product('1000.00', '1000.00'), 2]]);

        $this->get(route('shop.order.success', ['token' => $order->tracking_token, 'lang' => 'bn']))
            ->assertOk()
            ->assertSee('ধন্যবাদ! আপনার অর্ডারটি সম্পন্ন হয়েছে।')
            ->assertSee($order->order_number)
            ->assertSee('অপরিশোধিত')
            ->assertSee('ক্যাশ অন ডেলিভারি')
            ->assertSee('৳২,০০০')
            ->assertSee('value="'.$order->trackingUrl().'"', false)
            ->assertDontSee('Thank you! Your order is placed.')
            ->assertDontSee('Continue shopping');

        $this->withSession(['locale' => 'bn'])->get(route('shop.track', $order->tracking_token))
            ->assertOk()
            ->assertSee('অর্ডার '.$order->order_number)
            ->assertSee('পেন্ডিং')
            ->assertSee('ডেলিভারির অগ্রগতি')
            ->assertSee($this->bnDigits($order->created_at->format('Y')))
            ->assertDontSee('Payment status')
            ->assertDontSee('Delivery progress');
    }

    public function test_tracking_lookup_not_found_message_in_bangla(): void
    {
        $this->get(route('shop.track.lookup', ['order_number' => 'ORD-000000-00000', 'phone' => '01712345678', 'lang' => 'bn']))
            ->assertOk()
            ->assertSee('এই অর্ডার নম্বর ও মোবাইল নম্বরে কোনো অর্ডার খুঁজে পাওয়া যায়নি।')
            ->assertDontSee('We could not find an order');
    }

    public function test_admin_order_list_and_detail_in_bangla(): void
    {
        $order = $this->placeOrder([[$this->product('1500.00', '1200.00'), 1]]);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['lang' => 'bn']))
            ->assertOk()
            ->assertSee('সব অর্ডার এক জায়গা থেকে কনফার্ম, শিপ ও ট্র্যাক করুন।')
            ->assertSee('পেন্ডিং')
            ->assertSee('১ টি পণ্য')
            ->assertSee($order->order_number)
            ->assertSee('01712345678')            // phone stays in English digits
            ->assertDontSee('Export all filtered (CSV)')
            ->assertDontSee('Payment status');

        $this->actingAs($admin, 'admin')->get(route('admin.orders.show', ['order' => $order, 'lang' => 'bn']))
            ->assertOk()
            ->assertSee('অর্ডার কনফার্ম করুন')
            ->assertSee('সর্বমোট')
            ->assertSee('৳১,২৮০')                 // 1200 + default delivery 80
            ->assertSee('টাইমলাইন')
            ->assertSee('অর্ডার করা হয়েছে')
            ->assertDontSee('Grand total')
            ->assertDontSee('Internal notes')
            ->assertDontSee('Keep order');
    }

    public function test_admin_flash_message_in_bangla(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.confirm', $order), ['delivery_fee' => '80'])
            ->assertSessionHas('message', 'অর্ডার '.$order->order_number.' কনফার্ম হয়েছে। মোট: ৳৮৮০।');
    }

    public function test_invoice_packing_slip_and_csv_in_bangla(): void
    {
        $product = $this->product('1000.00', '1000.00');
        $product->update(['sku' => 'LAMP-01']);
        $order = $this->placeOrder([[$product, 3]]);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get(route('admin.orders.invoice', ['order' => $order, 'lang' => 'bn']))
            ->assertOk()
            ->assertSee('<html lang="bn">', false)
            ->assertSee('ইনভয়েস')
            ->assertSee('৳৩,০০০')
            ->assertSee('LAMP-01')
            ->assertSee($order->order_number)
            ->assertDontSee('Grand total')
            ->assertDontSee('Amount due');

        $this->actingAs($admin, 'admin')->get(route('admin.orders.packing-slip', ['order' => $order, 'lang' => 'bn']))
            ->assertOk()
            ->assertSee('প্যাকিং স্লিপ')
            ->assertSee('প্রাপক')
            ->assertDontSee('Ship to');

        $csv = $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])->get(route('admin.orders.export'))->streamedContent();
        $rows = array_map('str_getcsv', array_filter(explode("\n", trim(substr($csv, 3)))));

        $this->assertSame('অর্ডার নম্বর', $rows[0][0]);
        $this->assertSame($order->order_number, $rows[1][0]);
        $this->assertSame('3000.00', $rows[1][7]);       // values stay machine-readable
    }

    public function test_sms_uses_the_customers_saved_language(): void
    {
        Queue::fake();
        $this->setting('notification', 'order_confirmation_sms', true);
        $this->setting('notification', 'order_status_sms', true);
        $user = User::factory()->create(['locale' => 'bn']);

        $order = $this->placeOrder([[$this->product('1000.00', '1000.00'), 1]], [], $user);

        Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => str_contains($job->message, 'গ্রহণ করা হয়েছে')
            && str_contains($job->message, $order->order_number)
            && str_contains($job->message, $order->trackingUrl())
            && str_contains($job->message, '৳১,০৮০'));

        app(OrderStateMachine::class)->transition($order, OrderStatus::Confirmed, Actor::system());
        Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => str_contains($job->message, 'কনফার্ম হয়েছে'));
        $this->assertSame('en', app()->getLocale());
    }

    public function test_guest_sms_uses_the_shop_default_language(): void
    {
        Queue::fake();
        $this->setting('notification', 'order_confirmation_sms', true);
        $this->setting('general', 'default_locale', 'bn');

        $order = $this->placeOrder([[$this->product(), 1]]);

        Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => str_contains($job->message, 'আপনার অর্ডার '.$order->order_number));
    }
}
