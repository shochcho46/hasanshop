<?php

namespace Modules\User\Tests\Unit;

use Modules\User\Support\PhoneNormalizer;
use Tests\TestCase;

class PhoneNormalizerTest extends TestCase
{
    public function test_normalises_common_formats_to_eleven_digits(): void
    {
        foreach (['01712345678', '+8801712345678', '8801712345678', '01712-345678', ' 01712 345678 ', '+880 1712 345678'] as $input) {
            $this->assertSame('01712345678', PhoneNormalizer::normalize($input), $input);
        }
    }

    public function test_rejects_invalid_numbers(): void
    {
        foreach ([null, '', '12345', '01212345678', '0171234567', '017123456789', 'abc01712345678', '+14155552671'] as $input) {
            $this->assertNull(PhoneNormalizer::normalize($input), var_export($input, true));
        }
    }

    public function test_mask(): void
    {
        $this->assertSame('017******78', PhoneNormalizer::mask('+8801712345678'));
    }
}
