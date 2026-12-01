<?php

namespace Arqan\AiKit\Tests\Unit;

use Arqan\AiKit\Contracts\EmbeddingProvider;
use Arqan\AiKit\Exceptions\ProviderException;
use Arqan\AiKit\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

class MistralEmbeddingProviderTest extends TestCase
{
    private const KEY = 'secret-key-123';

    protected function setUp(): void
    {
        parent::setUp();

        config(['ai-kit.driver' => 'mistral', 'ai-kit.dimensions' => 2, 'ai-kit.mistral.key' => self::KEY]);
    }

    public function test_it_sends_every_text_in_a_single_request(): void
    {
        Http::fake(['*' => Http::response(['data' => [$this->item(0, [1, 0]), $this->item(1, [0, 1])]])]);

        $vectors = $this->provider()->embed(['a' => 'first', 'b' => 'second']);

        $this->assertSame([[1.0, 0.0], [0.0, 1.0]], $vectors);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.mistral.ai/v1/embeddings'
            && $request->hasHeader('Authorization', 'Bearer '.self::KEY)
            && $request->data() === ['model' => 'mistral-embed', 'input' => ['first', 'second']]);
    }

    public function test_the_endpoint_and_the_model_are_configurable(): void
    {
        config(['ai-kit.mistral.url' => 'https://api.eu.mistral.ai/v1/', 'ai-kit.mistral.model' => 'other-model']);
        Http::fake(['*' => Http::response(['data' => [$this->item(0, [1, 0])]])]);

        $this->provider()->embed(['text']);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.eu.mistral.ai/v1/embeddings'
            && $request['model'] === 'other-model');
        // A different model is a different vector space; a different endpoint is not.
        $this->assertSame('mistral:other-model', $this->provider()->model());
    }

    public function test_vectors_follow_the_order_of_the_texts_and_not_of_the_response(): void
    {
        Http::fake(['*' => Http::response(['data' => [$this->item(1, [0, 1]), $this->item(0, [1, 0])]])]);

        $this->assertSame([[1.0, 0.0], [0.0, 1.0]], $this->provider()->embed(['first', 'second']));
    }

    public function test_no_texts_means_no_request(): void
    {
        Http::fake();

        $this->assertSame([], $this->provider()->embed([]));
        Http::assertNothingSent();
    }

    public function test_invalid_utf8_does_not_break_the_request(): void
    {
        Http::fake(['*' => Http::response(['data' => [$this->item(0, [1, 0])]])]);

        $this->assertSame([[1.0, 0.0]], $this->provider()->embed(["caf\xE9"]));
    }

    public function test_a_missing_key_is_explained_before_any_request(): void
    {
        Http::fake();
        config(['ai-kit.mistral.key' => '']);

        $error = $this->failure();

        $this->assertStringContainsString('AI_KIT_MISTRAL_KEY', $error->getMessage());
        Http::assertNothingSent();
    }

    #[DataProvider('httpErrors')]
    public function test_http_errors_become_safe_provider_exceptions(int $status, string $message): void
    {
        Http::fake(['*' => Http::response(['message' => 'raw body '.self::KEY], $status)]);

        $error = $this->failure();

        $this->assertSame($status, $error->getCode());
        $this->assertStringContainsString($message, $error->getMessage());
        $this->assertLeaksNothing($error);
    }

    /** @return array<string, array{int, string}> */
    public static function httpErrors(): array
    {
        return [
            'redirect' => [302, 'rejected the request'],
            'bad request' => [400, 'rejected the request'],
            'unauthorized' => [401, 'rejected the API key'],
            'rate limit' => [429, 'rate limiting'],
            'server error' => [500, 'having problems'],
            'unavailable' => [503, 'having problems'],
        ];
    }

    public function test_a_timeout_becomes_a_safe_provider_exception(): void
    {
        Http::fake(['*' => Http::failedConnection('cURL error 28: timed out '.self::KEY)]);

        $error = $this->failure();

        $this->assertStringContainsString('did not answer in time', $error->getMessage());
        $this->assertLeaksNothing($error);
    }

    #[DataProvider('malformedBodies')]
    public function test_malformed_responses_are_rejected(mixed $body, string $message): void
    {
        Http::fake(['*' => Http::response($body)]);

        $this->assertStringContainsString($message, $this->failure()->getMessage());
    }

    /** @return array<string, array{mixed, string}> */
    public static function malformedBodies(): array
    {
        return [
            'not JSON' => ['<html>', 'number of vectors'],
            'no data' => [['data' => null], 'number of vectors'],
            'too few vectors' => [['data' => []], 'number of vectors'],
            'null vector' => [['data' => [['index' => 0, 'embedding' => null]]], 'number of vectors'],
            'wrong dimensions' => [['data' => [['index' => 0, 'embedding' => [1, 2, 3]]]], 'expected 2 dimensions, got 3'],
        ];
    }

    private function provider(): EmbeddingProvider
    {
        return $this->app->make(EmbeddingProvider::class);
    }

    private function failure(): ProviderException
    {
        try {
            $this->provider()->embed(['text']);
        } catch (ProviderException $error) {
            return $error;
        }

        $this->fail('No ProviderException was thrown.');
    }

    /** Casting to string includes the stack trace and any chained exception, as a log would. */
    private function assertLeaksNothing(ProviderException $error): void
    {
        $this->assertNull($error->getPrevious());
        $this->assertStringNotContainsString(self::KEY, (string) $error);
        $this->assertStringNotContainsString('raw body', (string) $error);
    }

    /**
     * @param  list<int>  $vector
     * @return array{index: int, embedding: list<int>}
     */
    private function item(int $index, array $vector): array
    {
        return ['index' => $index, 'embedding' => $vector];
    }
}
