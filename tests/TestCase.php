<?php

namespace Arqan\AiKit\Tests;

use Arqan\AiKit\AiKitServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected function getPackageProviders($app): array
    {
        return [AiKitServiceProvider::class];
    }
}
