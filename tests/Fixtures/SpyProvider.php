<?php

namespace Arqan\AiKit\Tests\Fixtures;

use Arqan\AiKit\Contracts\EmbeddingProvider;
use Arqan\AiKit\Providers\FakeEmbeddingProvider;
use Closure;

/** The fake driver, recording every call. */
class SpyProvider implements EmbeddingProvider
{
    /** @var list<list<string>> */
    public array $calls = [];

    public string $model = 'spy';

    /** Runs while the provider is "answering". */
    public ?Closure $during = null;

    public function embed(array $texts): array
    {
        $this->calls[] = array_values($texts);

        if ($this->during) {
            ($this->during)($this);
        }

        return (new FakeEmbeddingProvider(1024))->embed($texts);
    }

    public function model(): string
    {
        return $this->model;
    }
}
