<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base test case.
 *
 * The project had no tests/ directory at all before v13 — phpunit.xml pointed
 * at tests/Unit and tests/Feature and neither existed. This is the minimum
 * scaffolding to make `php artisan test` work.
 */
abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;
}
