<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tes tidak bergantung pada hasil "bun run build".
        $this->withoutVite();
        // Tes tidak boleh menghubungi internet, termasuk Midtrans.
        Http::preventStrayRequests();
    }
}
