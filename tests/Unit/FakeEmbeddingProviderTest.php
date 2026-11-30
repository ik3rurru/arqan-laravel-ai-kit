<?php

namespace Arqan\AiKit\Tests\Unit;

use Arqan\AiKit\Providers\FakeEmbeddingProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FakeEmbeddingProviderTest extends TestCase
{
    public function test_it_is_deterministic_across_instances(): void
    {
        $this->assertSame(
            (new FakeEmbeddingProvider(1024))->embed(['late delivery']),
            (new FakeEmbeddingProvider(1024))->embed(['late delivery']),
        );
    }

    public function test_it_returns_one_vector_per_text_in_order(): void
    {
        $provider = new FakeEmbeddingProvider(1024);

        $this->assertSame(
            [...$provider->embed(['one']), ...$provider->embed(['two'])],
            $provider->embed(['b' => 'one', 'a' => 'two']),
        );
        $this->assertSame([], $provider->embed([]));
    }

    #[DataProvider('awkwardTexts')]
    public function test_every_vector_has_length_one(string $text): void
    {
        [$vector] = (new FakeEmbeddingProvider(1024))->embed([$text]);

        $this->assertCount(1024, $vector);
        $this->assertEqualsWithDelta(1.0, $this->cosine($vector, $vector), 1e-9);
    }

    /** @return array<string, array{string}> */
    public static function awkwardTexts(): array
    {
        return [
            'words' => ['The customer is upset about delays'],
            'empty' => [''],
            'symbols' => ['¿?!'],
            'non-latin' => ['日本語'],
            'invalid UTF-8' => ["\xB1\x31"],
        ];
    }

    public function test_case_and_accents_make_no_difference(): void
    {
        [$accented, $plain] = (new FakeEmbeddingProvider(1024))->embed(['FACTURACIÓN', 'facturacion']);

        $this->assertSame($accented, $plain);
    }

    public function test_shared_wording_scores_higher(): void
    {
        [$query, $similar, $different] = (new FakeEmbeddingProvider(1024))
            ->embed(['billing with delays', 'a delay in the billing', 'product demo']);

        $this->assertGreaterThan($this->cosine($query, $different) + 0.3, $this->cosine($query, $similar));
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    private function cosine(array $a, array $b): float
    {
        return array_sum(array_map(fn (float $x, float $y) => $x * $y, $a, $b));
    }
}
