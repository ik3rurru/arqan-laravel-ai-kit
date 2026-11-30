<?php

namespace Arqan\AiKit;

use Arqan\AiKit\Contracts\EmbeddingProvider;
use Arqan\AiKit\Providers\FakeEmbeddingProvider;
use Arqan\AiKit\Providers\MistralEmbeddingProvider;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Manager;

/** @method EmbeddingProvider driver(?string $driver = null) */
class AiKitManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return $this->config->string('ai-kit.driver');
    }

    protected function createMistralDriver(): EmbeddingProvider
    {
        return new MistralEmbeddingProvider(
            $this->container->make(Factory::class),
            $this->config->get('ai-kit.mistral.key'),
            $this->config->string('ai-kit.mistral.url'),
            $this->config->string('ai-kit.mistral.model'),
            $this->config->integer('ai-kit.dimensions'),
            $this->config->integer('ai-kit.mistral.timeout'),
        );
    }

    protected function createFakeDriver(): EmbeddingProvider
    {
        return new FakeEmbeddingProvider($this->config->integer('ai-kit.dimensions'));
    }
}
