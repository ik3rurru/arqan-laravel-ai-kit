<?php

namespace Arqan\AiKit\Tests\Feature;

use Arqan\AiKit\AiKitServiceProvider;
use Arqan\AiKit\Tests\DatabaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class MigrationTest extends DatabaseTestCase
{
    public function test_the_vector_column_has_an_hnsw_cosine_index(): void
    {
        $indexes = DB::table('pg_indexes')->where('tablename', 'ai_kit_embeddings')->pluck('indexdef')->implode("\n");

        $this->assertMatchesRegularExpression('/USING hnsw \(embedding .*vector_cosine_ops\)/', $indexes);
    }

    public function test_the_vector_size_comes_from_the_config(): void
    {
        $type = DB::scalar("select format_type(atttypid, atttypmod) from pg_attribute
            where attrelid = 'ai_kit_embeddings'::regclass and attname = 'embedding'");

        $this->assertSame('vector(1024)', $type);
    }

    public function test_the_migrations_can_be_published(): void
    {
        $this->assertSame(
            [database_path('migrations')],
            array_values(ServiceProvider::pathsToPublish(AiKitServiceProvider::class, 'ai-kit-migrations')),
        );
    }
}
