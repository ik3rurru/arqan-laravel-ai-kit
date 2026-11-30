<?php

namespace Arqan\AiKit\Tests\Feature;

use Arqan\AiKit\Exceptions\ProviderException;
use Arqan\AiKit\Models\Embedding;
use Arqan\AiKit\Tests\DatabaseTestCase;
use Arqan\AiKit\Tests\Fixtures\Note;
use Illuminate\Foundation\Auth\User;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\DataProvider;

class IndexCommandTest extends DatabaseTestCase
{
    public function test_it_indexes_existing_records_in_batches(): void
    {
        $notes = array_map(fn (int $i) => $this->quietNote("note {$i}"), range(1, 100));

        $this->index()->expectsOutputToContain('100 embeddings generated')->assertSuccessful();

        $this->assertSame([64, 36], array_map(count(...), $this->provider->calls));
        $this->assertEqualsCanonicalizing(array_column($notes, 'id'), Embedding::pluck('embeddable_id')->all());
    }

    public function test_every_record_gets_the_vector_of_its_own_text(): void
    {
        $notes = [$this->quietNote('alpha'), $this->quietNote('beta'), $this->quietNote('gamma')];

        $this->index()->assertSuccessful();

        foreach ($notes as $note) {
            [$expected] = $this->provider->embed([$note->body]);
            $this->assertEqualsWithDelta($expected, $note->embedding()->firstOrFail()->embedding, 1e-6);
        }
    }

    public function test_a_second_run_does_not_call_the_provider(): void
    {
        $this->quietNote('text');
        $this->index()->run();

        $this->index()->expectsOutputToContain('0 embeddings generated')->assertSuccessful();

        $this->assertCount(1, $this->provider->calls);
    }

    public function test_batches_are_also_limited_by_characters(): void
    {
        config(['ai-kit.batch.characters' => 10]);
        array_map($this->quietNote(...), ['aaaaa', 'bbbbb', 'c', 'dd', 'a text longer than the limit', 'e']);

        $this->index()->assertSuccessful();

        $this->assertSame(
            [['aaaaa', 'bbbbb'], ['c', 'dd'], ['a text longer than the limit'], ['e']],
            $this->provider->calls,
        );
    }

    public function test_it_skips_soft_deleted_records_but_ignores_other_scopes(): void
    {
        $this->quietNote('deleted')->deleteQuietly();
        $this->quietNote('hidden by a scope');
        Note::addGlobalScope('nothing', fn ($query) => $query->whereRaw('false'));

        try {
            $this->index()->assertSuccessful();
        } finally {
            Note::clearBootedModels();
            Note::setAllGlobalScopes([]);
        }

        $this->assertSame([['hidden by a scope']], $this->provider->calls);
    }

    public function test_after_a_provider_failure_it_resumes_where_it_stopped(): void
    {
        config(['ai-kit.batch.texts' => 1]);
        $this->quietNote('first');
        $this->quietNote('second');
        $this->provider->during = fn () => count($this->provider->calls) === 2
            ? throw ProviderException::failed('Spy', 429)
            : null;

        $this->index()->expectsOutputToContain('HTTP 429')->assertFailed();
        $this->index()->assertSuccessful();

        $this->assertSame([['first'], ['second'], ['second']], $this->provider->calls);
        $this->assertSame(2, Embedding::count());
    }

    #[DataProvider('invalidModels')]
    public function test_it_rejects_anything_that_cannot_be_indexed(string $class): void
    {
        $this->artisan('ai-kit:index', ['model' => $class])
            ->expectsOutputToContain('HasEmbeddings')
            ->assertFailed();
    }

    /** @return array<string, array{string}> */
    public static function invalidModels(): array
    {
        return [
            'missing class' => ['App\Models\Nope'],
            'not a model' => [self::class],
            'model without the trait' => [User::class],
        ];
    }

    private function index(): PendingCommand
    {
        $command = $this->artisan('ai-kit:index', ['model' => Note::class]);
        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command;
    }
}
