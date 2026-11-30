<?php

namespace Arqan\AiKit\Tests\Feature;

use Arqan\AiKit\AiKitServiceProvider;
use Arqan\AiKit\Tests\TestCase;
use Illuminate\Support\Facades\DB;

class EnvironmentTest extends TestCase
{
    public function test_composer_declares_the_provider_for_auto_discovery(): void
    {
        $composer = json_decode((string) file_get_contents(__DIR__.'/../../composer.json'), true);

        $this->assertSame([AiKitServiceProvider::class], $composer['extra']['laravel']['providers']);
    }

    /** Iterative index scans, which filtered searches depend on, arrived in pgvector 0.8. */
    public function test_the_database_offers_a_recent_enough_pgvector(): void
    {
        $version = DB::scalar("select default_version from pg_available_extensions where name = 'vector'");

        $this->assertIsString($version, 'pgvector is not available on this server.');
        $this->assertTrue(version_compare($version, '0.8.0', '>='), "pgvector {$version} is too old.");
    }
}
