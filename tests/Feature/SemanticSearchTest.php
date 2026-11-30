<?php

namespace Arqan\AiKit\Tests\Feature;

use Arqan\AiKit\Exceptions\ProviderException;
use Arqan\AiKit\Models\Embedding;
use Arqan\AiKit\Tests\DatabaseTestCase;
use Arqan\AiKit\Tests\Fixtures\Note;
use Arqan\AiKit\Tests\Fixtures\PlainNote;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SemanticSearchTest extends DatabaseTestCase
{
    public function test_it_returns_models_ordered_by_similarity(): void
    {
        $this->notes('invoice with delays', 'product demo', 'delay in the invoice');

        $results = Note::semanticSearch('delays invoice')->get();

        $this->assertSame(['invoice with delays', 'delay in the invoice', 'product demo'], $results->pluck('body')->all());
    }

    public function test_each_result_carries_its_cosine_similarity(): void
    {
        $this->notes('late delivery', 'zzz');

        [$same, $other] = Note::semanticSearch('late delivery')->get()->all();

        $this->assertEqualsWithDelta(1.0, $same->similarity, 1e-6);
        $this->assertSame('float', get_debug_type($other->getAttribute('similarity')));
        $this->assertLessThan(0.5, $other->similarity);
    }

    public function test_take_limits_the_results(): void
    {
        $this->notes('a one', 'a two', 'a three');

        $this->assertCount(2, Note::semanticSearch('a')->take(2)->get());
    }

    public function test_it_combines_with_conditions_on_columns_the_embeddings_table_also_has(): void
    {
        [$first, $second] = $this->notes('late delivery', 'late invoice');
        $second->update(['color' => 'red']);

        $this->assertResults([$first], Note::where('id', $first->id)->semanticSearch('late'));
        $this->assertResults([$first], Note::semanticSearch('late')->where('id', $first->id));
        $this->assertResults([$second], Note::where('color', 'red')->semanticSearch('late'));
        $this->assertResults([], Note::semanticSearch('late')->where('created_at', '<', now()->subYear()));
        $this->assertSame([$first->id], Note::semanticSearch('late')->where('color', 'yellow')->pluck('id')->all());
    }

    public function test_or_conditions_do_not_leak_other_records(): void
    {
        [$first, $second] = $this->notes('late delivery', 'late invoice', 'late for another reason');
        // A vector of another class with the same id must not duplicate the result.
        PlainNote::findOrFail($first->id)->update(['color' => 'red']);

        $results = Note::where('id', $first->id)->orWhere('id', $second->id)->semanticSearch('late')->get();

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $results->modelKeys());
    }

    public function test_it_respects_the_columns_already_selected(): void
    {
        $this->notes('late delivery');

        $result = Note::select('body')->semanticSearch('late')->firstOrFail();

        $this->assertEqualsCanonicalizing(['body', 'similarity'], array_keys($result->getAttributes()));
    }

    public function test_it_counts_and_paginates(): void
    {
        $this->notes('late one', 'late two', 'late three');

        $page = Note::semanticSearch('late')->paginate(2, page: 2);

        $this->assertSame(3, $page->total());
        $this->assertCount(1, $page->items());
        $this->assertSame(3, Note::semanticSearch('late')->count());
    }

    public function test_soft_deleted_records_are_hidden_unless_asked_for(): void
    {
        [$note] = $this->notes('late delivery');
        $note->delete();

        $this->assertResults([], Note::semanticSearch('late'));
        $this->assertResults([$note], Note::withTrashed()->semanticSearch('late'));
    }

    public function test_it_only_finds_records_of_its_own_class(): void
    {
        [$note] = $this->notes('late delivery');
        Embedding::query()->update(['embeddable_type' => PlainNote::class]);

        $this->assertResults([], Note::semanticSearch('late'));
        $this->assertSame([$note->id], PlainNote::semanticSearch('late')->pluck('id')->all());
    }

    public function test_vectors_from_another_model_are_never_compared(): void
    {
        $this->notes('late delivery');
        $this->provider->model = 'newer';

        $this->assertResults([], Note::semanticSearch('late'));
    }

    public function test_records_without_an_embedding_are_left_out(): void
    {
        $this->quietNote('late delivery');

        $this->assertResults([], Note::semanticSearch('late'));
    }

    public function test_a_blank_query_finds_nothing_and_calls_nobody(): void
    {
        $this->notes('late delivery');
        $this->provider->calls = [];

        $this->assertResults([], Note::semanticSearch(" \n "));
        $this->assertSame([], $this->provider->calls);
    }

    public function test_the_query_is_prepared_like_any_indexed_text(): void
    {
        config(['ai-kit.max_text_length' => 4]);

        Note::semanticSearch('  late delivery ')->get();

        $this->assertSame([['late']], $this->provider->calls);
    }

    public function test_the_text_and_the_vector_travel_as_bindings(): void
    {
        $text = "'; drop table notes; --";
        [$vector] = $this->provider->embed([$text]);
        $json = json_encode($vector, JSON_THROW_ON_ERROR);

        $query = Note::semanticSearch($text)->where('color', $text);

        $this->assertStringNotContainsString('drop table', $query->toSql());
        $this->assertDoesNotMatchRegularExpression('/\[[\d.,e-]+\]/', $query->toSql());
        $this->assertSame([$json, Note::class, 'spy', $text, $json], $query->getBindings());
        $this->assertResults([], $query);
    }

    public function test_a_selective_condition_does_not_lose_results(): void
    {
        foreach (range(1, 300) as $i) {
            $this->quietNote("note {$i}");
        }
        $this->artisan('ai-kit:index', ['model' => Note::class]);
        // The ten records that match are the furthest from the query.
        $furthest = Note::semanticSearch('note 1')->get()->reverse()->take(10);
        Note::whereKey($furthest->modelKeys())->update(['color' => 'red']);
        // Force the HNSW scan, which the planner avoids on a table this small.
        DB::statement('set local enable_seqscan = off');
        DB::statement('set local enable_sort = off');

        $query = Note::where('color', 'red')->semanticSearch('note 1')->take(10);

        $this->assertStringContainsString('ai_kit_embeddings_embedding_vectorindex', $query->explain()->implode('QUERY PLAN', "\n"));
        $this->assertCount(10, $query->get());
    }

    public function test_provider_failures_surface_as_provider_exceptions(): void
    {
        $this->provider->during = fn () => throw ProviderException::failed('Spy', 503);

        $this->expectException(ProviderException::class);

        Note::semanticSearch('late')->get();
    }

    /** @return list<Note> */
    private function notes(string ...$bodies): array
    {
        return array_map(fn (string $body) => Note::create(['body' => $body]), array_values($bodies));
    }

    /**
     * @param  list<Note>  $expected
     * @param  Builder<Note>  $query
     */
    private function assertResults(array $expected, Builder $query): void
    {
        $this->assertSame(array_column($expected, 'id'), array_column($query->get()->all(), 'id'));
    }
}
