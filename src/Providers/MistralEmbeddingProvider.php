<?php

namespace Arqan\AiKit\Providers;

use Arqan\AiKit\Contracts\EmbeddingProvider;
use Arqan\AiKit\Exceptions\ProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use SensitiveParameter;

class MistralEmbeddingProvider implements EmbeddingProvider
{
    public function __construct(
        private readonly Factory $http,
        #[SensitiveParameter] private readonly ?string $key,
        private readonly string $url,
        private readonly string $model,
        private readonly int $dimensions,
        private readonly int $timeout,
    ) {}

    public function embed(array $texts): array
    {
        if ($texts === []) {
            return [];
        }

        if (blank($this->key)) {
            throw ProviderException::missingKey('Mistral', 'AI_KIT_MISTRAL_KEY');
        }

        try {
            $response = $this->http->withToken($this->key)
                ->acceptJson()
                ->timeout($this->timeout)
                ->withoutRedirecting()
                ->post(rtrim($this->url, '/').'/embeddings', [
                    'model' => $this->model,
                    // Invalid UTF-8 cannot be encoded as JSON.
                    'input' => array_map(mb_scrub(...), array_values($texts)),
                ]);
        } catch (ConnectionException) {
            throw ProviderException::unreachable('Mistral');
        }

        if (! $response->successful()) {
            throw ProviderException::failed('Mistral', $response->status());
        }

        return $this->vectors($response->json('data'), count($texts));
    }

    public function model(): string
    {
        return "mistral:{$this->model}";
    }

    /** @return list<list<float>> */
    private function vectors(mixed $data, int $expected): array
    {
        // Reordering by index keeps every vector paired with its own text.
        $byIndex = is_array($data) ? array_column($data, 'embedding', 'index') : [];
        $vectors = [];

        for ($i = 0; $i < $expected; $i++) {
            $vector = $byIndex[$i] ?? null;

            if (! is_array($vector)) {
                throw ProviderException::unexpectedResponse('Mistral', 'the number of vectors does not match the number of texts');
            }

            if (count($vector) !== $this->dimensions) {
                throw ProviderException::unexpectedResponse('Mistral', "expected {$this->dimensions} dimensions, got ".count($vector));
            }

            $vectors[] = array_map(floatval(...), array_values($vector));
        }

        return $vectors;
    }
}
