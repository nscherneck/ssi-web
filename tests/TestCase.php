<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Let errors surface with their real message instead of a 500 page.
        $this->withoutExceptionHandling();
    }
}
