<?php

namespace Arqan\AiKit\Contracts;

use Arqan\AiKit\Exceptions\ProviderException;

interface EmbeddingProvider
{
    /**
     * Turn each text into a vector, in the same order.
     *
     * @param  array<array-key, string>  $texts
     * @return list<list<float>>
     *
     * @throws ProviderException
     */
    public function embed(array $texts): array;

    /**
     * Identifies the vector space. Vectors from different models cannot be
     * compared, so this must change whenever the vectors would.
     */
    public function model(): string;
}
