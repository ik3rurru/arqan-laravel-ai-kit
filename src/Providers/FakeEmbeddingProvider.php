<?php

namespace Arqan\AiKit\Providers;

use Arqan\AiKit\Contracts\EmbeddingProvider;
use Illuminate\Support\Str;

/**
 * Offline and deterministic: counts hashed letter trigrams, so texts that share
 * wording score close together. It knows nothing about meaning: "angry" and
 * "upset" are unrelated here.
 */
class FakeEmbeddingProvider implements EmbeddingProvider
{
    public function __construct(private readonly int $dimensions) {}

    public function embed(array $texts): array
    {
        return array_map($this->vector(...), array_values($texts));
    }

    public function model(): string
    {
        return 'fake';
    }

    /** @return list<float> */
    private function vector(string $text): array
    {
        $vector = array_fill(0, $this->dimensions, 0.0);

        // Counts only ever add up, so no vector is all zeros (cosine is undefined there).
        foreach ($this->features(mb_scrub($text)) as $feature) {
            $vector[crc32($feature) % $this->dimensions]++;
        }

        $norm = sqrt(array_sum(array_map(fn (float $x) => $x * $x, $vector)));

        return array_map(fn (float $x) => $x / $norm, $vector);
    }

    /** @return non-empty-list<string> */
    private function features(string $text): array
    {
        $words = preg_split('/[^a-z0-9]+/', strtolower(Str::ascii($text)), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $features = [];

        foreach ($words as $word) {
            $padded = " {$word} ";

            for ($i = 0; $i <= strlen($padded) - 3; $i++) {
                $features[] = substr($padded, $i, 3);
            }
        }

        // Text with nothing to transliterate (only symbols, or empty) is one opaque feature.
        return $features ?: [$text];
    }
}
