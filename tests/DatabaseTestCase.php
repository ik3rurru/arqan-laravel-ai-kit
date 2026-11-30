<?php

namespace Arqan\AiKit\Tests;

use Arqan\AiKit\AiKitManager;
use Arqan\AiKit\Tests\Fixtures\Note;
use Arqan\AiKit\Tests\Fixtures\SpyProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;

/** Runs against a real PostgreSQL with pgvector. */
abstract class DatabaseTestCase extends TestCase
{
    use RefreshDatabase;

    protected SpyProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $spy = $this->provider = new SpyProvider;
        $this->app->make(AiKitManager::class)->extend('spy', fn () => $spy);
        config(['ai-kit.driver' => 'spy']);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/migrations');
    }

    /** Creates a note without triggering the automatic indexing. */
    protected function quietNote(string $body): Note
    {
        $note = new Note(['body' => $body]);
        $note->saveQuietly();

        return $note;
    }
}
