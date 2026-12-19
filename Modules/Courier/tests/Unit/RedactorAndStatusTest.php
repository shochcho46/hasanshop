<?php

namespace Modules\Courier\Tests\Unit;

use Modules\Courier\Support\CourierStatus;
use Modules\Courier\Support\Redactor;
use PHPUnit\Framework\TestCase;

class RedactorAndStatusTest extends TestCase
{
    public function test_redacts_sensitive_keys_and_secret_values(): void
    {
        $data = Redactor::redact([
            'headers' => ['Api-Key' => 'k', 'Secret-Key' => 's', 'Authorization' => 'Bearer x', 'Content-Type' => 'application/json'],
            'body' => ['invoice' => 'ORD-1', 'tracking_code' => 'ABC', 'note' => 'key is MYSECRETVALUE here'],
            'token' => 'abc',
        ], ['MYSECRETVALUE', null, '']);

        $this->assertSame('[redacted]', $data['headers']['Api-Key']);
        $this->assertSame('[redacted]', $data['headers']['Secret-Key']);
        $this->assertSame('[redacted]', $data['headers']['Authorization']);
        $this->assertSame('application/json', $data['headers']['Content-Type']);
        $this->assertSame('ABC', $data['body']['tracking_code']);
        $this->assertSame('key is [redacted] here', $data['body']['note']);
        $this->assertSame('[redacted]', $data['token']);
    }

    public function test_courier_status_helpers(): void
    {
        $this->assertSame('partial_delivered', CourierStatus::normalize(' Partial-Delivered '));
        $this->assertNull(CourierStatus::normalize(''));
        $this->assertNull(CourierStatus::normalize(['x']));
        $this->assertTrue(CourierStatus::isFinal('cancelled'));
        $this->assertFalse(CourierStatus::isFinal('delivered_approval_pending'));
        $this->assertTrue(CourierStatus::isDelivered('partial_delivered'));
        $this->assertSame('Brand New', CourierStatus::label('brand_new'));
        $this->assertSame('—', CourierStatus::label(null));
        $this->assertSame('warning', CourierStatus::color('hold'));
    }
}
