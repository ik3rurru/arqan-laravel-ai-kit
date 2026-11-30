<?php

namespace Arqan\AiKit\Tests;

use Arqan\AiKit\AiKitServiceProvider;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [AiKitServiceProvider::class];
    }
}
