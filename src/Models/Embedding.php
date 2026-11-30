<?php

namespace Arqan\AiKit\Models;

use Arqan\AiKit\Contracts\EmbeddingProvider;
use Arqan\AiKit\Exceptions\ProviderException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int|string $embeddable_id
 * @property string $model
 * @property string $hash
 * @property list<float> $embedding
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Embedding extends Model
{
    protected $table = 'ai_kit_embeddings';

    // pgvector reads and writes vectors as JSON-style arrays.
    protected $casts = ['embedding' => 'array'];

    /**
     * Bring the stored vectors of these models (all of one class) up to date,
     * calling the provider only for texts that changed.
     *
     * @param  Collection<int, covariant Model>  $models
     * @return int how many vectors were generated
     *
     * @throws ProviderException
     */
    public static function sync(Collection $models, int $rechecks = 3): int
    {
        if ($models->isEmpty()) {
            return 0;
        }

        $provider = app(EmbeddingProvider::class);
        $type = $models->firstOrFail()->getMorphClass();
        $texts = [];
        $hashes = [];

        foreach ($models as $model) {
            $text = self::textOf($model);
            $texts[$model->getKey()] = $text;
            // The model is part of the hash, so switching drivers regenerates everything.
            $hashes[$model->getKey()] = hash('sha256', $provider->model()."\0".$text);
        }

        self::forget($type, array_keys($texts, '', true));

        $known = self::ofModels($type, array_keys($texts))->pluck('hash', 'embeddable_id');
        $pending = array_filter(
            $texts,
            fn (string $text, int|string $id) => $text !== '' && $known->get($id) !== $hashes[$id],
            ARRAY_FILTER_USE_BOTH,
        );

        foreach (self::batches($pending) as $batch) {
            $vectors = array_combine(array_keys($batch), $provider->embed($batch));
            $rows = [];

            foreach ($vectors as $id => $vector) {
                $rows[] = [
                    'embeddable_type' => $type,
                    'embeddable_id' => $id,
                    'model' => $provider->model(),
                    'hash' => $hashes[$id],
                    'embedding' => json_encode($vector, JSON_THROW_ON_ERROR),
                ];
            }

            self::query()->upsert($rows, ['embeddable_type', 'embeddable_id'], ['model', 'hash', 'embedding']);
        }

        if ($pending === [] || $rechecks === 0) {
            return count($pending);
        }

        // The provider takes a while to answer. If a record changed or disappeared
        // meanwhile, what we just wrote may have overwritten a newer vector. The
        // limit on rechecks is for texts that are never stable, such as one with a clock.
        $written = $models->filter(fn (Model $model) => isset($pending[$model->getKey()]));
        $fresh = $written->fresh();
        self::forget($type, array_values(array_diff($written->modelKeys(), $fresh->modelKeys())));

        return count($pending) + self::sync($fresh, $rechecks - 1);
    }

    /** @param  list<int|string>  $ids */
    public static function forget(string $type, array $ids): void
    {
        if ($ids !== []) {
            self::ofModels($type, $ids)->delete();
        }
    }

    /**
     * @param  list<int|string>  $ids
     * @return Builder<self>
     */
    private static function ofModels(string $type, array $ids): Builder
    {
        return self::query()->where('embeddable_type', $type)->whereIn('embeddable_id', $ids);
    }

    private static function textOf(Model $model): string
    {
        // @phpstan-ignore method.notFound (declared by HasEmbeddings, and a trait is not a type)
        return self::prepare($model->toEmbeddingText());
    }

    /** Texts and search queries go through the same steps before reaching the provider. */
    public static function prepare(string $text): string
    {
        return mb_substr(trim($text), 0, config()->integer('ai-kit.max_text_length'));
    }

    /**
     * Splits by total length. Callers already limit how many texts they pass.
     *
     * @param  array<int|string, string>  $texts
     * @return list<non-empty-array<int|string, string>>
     */
    private static function batches(array $texts): array
    {
        $batches = [];
        $batch = [];
        $characters = 0;

        foreach ($texts as $id => $text) {
            $length = mb_strlen($text);

            if ($batch !== [] && $characters + $length > config()->integer('ai-kit.batch.characters')) {
                $batches[] = $batch;
                $batch = [];
                $characters = 0;
            }

            $batch[$id] = $text;
            $characters += $length;
        }

        return $batch === [] ? $batches : [...$batches, $batch];
    }
}
