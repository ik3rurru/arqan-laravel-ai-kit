<?php

namespace Arqan\AiKit\Tests\Feature;

use Arqan\AiKit\Jobs\GenerateEmbedding;
use Arqan\AiKit\Models\Embedding;
use Arqan\AiKit\Providers\FakeEmbeddingProvider;
use Arqan\AiKit\Tests\DatabaseTestCase;
use Arqan\AiKit\Tests\Fixtures\Note;
use Arqan\AiKit\Tests\Fixtures\PlainNote;
use Arqan\AiKit\Tests\Fixtures\UuidNote;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;

/** The sync queue runs each job as soon as the surrounding transaction commits. */
class HasEmbeddingsTest extends DatabaseTestCase
{
    public function test_creating_a_model_stores_its_embedding(): void
    {
        $note = Note::create(['body' => 'late delivery']);

        $embedding = $note->embedding()->firstOrFail();
        [$expected] = (new FakeEmbeddingProvider(1024))->embed(['late delivery']);

        $this->assertSame('spy', $embedding->model);
        $this->assertSame(hash('sha256', "spy\0late delivery"), $embedding->hash);
        $this->assertEqualsWithDelta($expected, $embedding->embedding, 1e-6);
        $this->assertNotNull($embedding->created_at);
        $this->assertNotNull($embedding->updated_at);
    }

    public function test_changing_the_text_replaces_the_embedding(): void
    {
        $note = Note::create(['body' => 'first']);
        $before = $note->embedding()->firstOrFail();

        $note->update(['body' => 'second']);
        $after = $note->embedding()->firstOrFail();

        $this->assertSame([['first'], ['second']], $this->provider->calls);
        $this->assertSame(1, Embedding::count());
        $this->assertNotSame($before->hash, $after->hash);
        $this->assertNotSame($before->embedding, $after->embedding);
    }

    public function test_changing_anything_else_does_not_call_the_provider(): void
    {
        $note = Note::create(['body' => 'same text']);

        $note->update(['color' => 'red']);

        $this->assertCount(1, $this->provider->calls);
    }

    public function test_saving_without_changes_queues_nothing(): void
    {
        $note = Note::findOrFail($this->quietNote('text')->id);
        Queue::fake();

        $note->save();

        Queue::assertNothingPushed();
    }

    public function test_the_work_is_queued(): void
    {
        Queue::fake();

        Note::create(['body' => 'text']);

        Queue::assertPushed(GenerateEmbedding::class, 1);
        $this->assertSame([], $this->provider->calls);
    }

    public function test_a_rolled_back_change_is_never_sent_to_the_provider(): void
    {
        DB::beginTransaction();
        Note::create(['body' => 'secret']);
        DB::rollBack();

        $this->assertSame([], $this->provider->calls);
    }

    public function test_switching_models_regenerates_the_embedding(): void
    {
        $note = Note::create(['body' => 'text']);
        $this->provider->model = 'newer';

        $note->update(['color' => 'red']);

        $this->assertSame('newer', $note->embedding()->firstOrFail()->model);
        $this->assertSame(1, Embedding::count());
    }

    public function test_blank_text_is_not_sent_and_removes_the_embedding(): void
    {
        $note = Note::create(['body' => 'text']);

        $note->update(['body' => "  \n "]);

        $this->assertSame([['text']], $this->provider->calls);
        $this->assertSame(0, Embedding::count());
    }

    public function test_long_text_is_cut_by_characters_and_not_by_bytes(): void
    {
        config(['ai-kit.max_text_length' => 3]);

        Note::create(['body' => 'ñandú']);

        $this->assertSame([['ñan']], $this->provider->calls);
    }

    public function test_soft_deleting_keeps_the_embedding_and_restoring_is_free(): void
    {
        $note = Note::create(['body' => 'text']);

        $note->delete();
        $this->assertSame(1, Embedding::count());

        $note->restore();
        $this->assertCount(1, $this->provider->calls);
    }

    public function test_force_deleting_removes_only_its_own_embedding(): void
    {
        $note = Note::create(['body' => 'text']);
        $other = Note::create(['body' => 'other']);

        $note->forceDelete();

        $this->assertSame([$other->id], Embedding::pluck('embeddable_id')->all());
    }

    public function test_models_of_different_classes_with_the_same_id_do_not_collide(): void
    {
        $note = Note::create(['body' => 'text']);
        $plain = PlainNote::findOrFail($note->id);

        $plain->update(['color' => 'red']);
        $this->assertSame([['text'], ['plain text']], $this->provider->calls);
        $this->assertSame(2, Embedding::count());

        // Without soft deletes, any deletion is final.
        $plain->delete();
        $this->assertSame([Note::class], Embedding::pluck('embeddable_type')->all());
    }

    public function test_it_follows_apps_that_use_uuid_keys(): void
    {
        // PostgreSQL rolls back schema changes too, so this does not leak into other tests.
        Schema::drop('ai_kit_embeddings');
        Schema::create('uuid_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('body');
            $table->timestamps();
        });
        Schema::morphUsingUuids();

        try {
            (require __DIR__.'/../../database/migrations/2026_11_30_000000_create_ai_kit_embeddings_table.php')->up();
        } finally {
            Schema::defaultMorphKeyType('int');
        }

        $note = UuidNote::create(['body' => 'text']);
        $note->update(['body' => 'other text']);

        $this->assertSame([$note->id], Embedding::pluck('embeddable_id')->all());
        $this->assertSame([['text'], ['other text']], $this->provider->calls);
    }

    public function test_a_change_made_while_the_provider_answers_is_not_lost(): void
    {
        $note = $this->quietNote('old');
        $this->provider->during = function () use ($note) {
            $this->provider->during = null;
            Note::findOrFail($note->id)->update(['body' => 'new']);
        };

        GenerateEmbedding::dispatch($note);

        // The slow job wrote "old" over "new", noticed, and corrected itself.
        $this->assertSame(hash('sha256', "spy\0new"), $note->embedding()->firstOrFail()->hash);
    }

    public function test_a_record_deleted_while_the_provider_answers_leaves_no_embedding(): void
    {
        $note = $this->quietNote('text');
        $this->provider->during = fn () => Note::findOrFail($note->id)->forceDelete();

        GenerateEmbedding::dispatch($note);

        $this->assertSame(0, Embedding::count());
    }

    public function test_a_record_deleted_before_the_job_runs_is_ignored(): void
    {
        $note = $this->quietNote('text');
        $note->newQueryWithoutScopes()->whereKey($note->id)->toBase()->delete();

        GenerateEmbedding::dispatch($note);

        $this->assertSame([], $this->provider->calls);
    }

    public function test_loaded_relations_do_not_travel_with_the_job(): void
    {
        $note = Note::create(['body' => 'text'])->load('embedding');

        $this->assertSame([], (new GenerateEmbedding($note))->model->getRelations());
        $this->assertTrue($note->relationLoaded('embedding'));
    }

    public function test_a_text_that_never_settles_does_not_loop_forever(): void
    {
        $note = $this->quietNote('v0');
        $this->provider->during = function () use ($note) {
            Note::whereKey($note->id)->update(['body' => 'v'.count($this->provider->calls)]);
        };

        GenerateEmbedding::dispatch($note);

        $this->assertCount(4, $this->provider->calls);
    }
}
