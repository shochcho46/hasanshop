<?php

namespace Tests\Feature\I18n;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/** Base for the Bangla i18n tests: Carbon's locale is process-global, so put it back after each test. */
abstract class I18nTestCase extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setLocale('en');
        Date::setLocale('en');

        parent::tearDown();
    }
}
