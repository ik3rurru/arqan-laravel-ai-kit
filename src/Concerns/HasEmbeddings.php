<?php

namespace Arqan\AiKit\Concerns;

use Arqan\AiKit\Jobs\GenerateEmbedding;
use Arqan\AiKit\Models\Embedding;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** @mixin Model */
trait HasEmbeddings
{
    /** The text to index. This is all that is ever sent to the provider. */
    abstract public function toEmbeddingText(): string;

    public static function bootHasEmbeddings(): void
    {
        static::saved(function (self $model) {
            if ($model->wasRecentlyCreated || $model->wasChanged()) {
                GenerateEmbedding::dispatch($model)->afterCommit();
            }
        });

        static::deleted(function (self $model) {
            // Soft-deleted records keep their vector, so restoring them costs nothing.
            if (! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
                Embedding::forget($model->getMorphClass(), [$model->getKey()]);
            }
        });
    }

    /** @return MorphOne<Embedding, $this> */
    public function embedding(): MorphOne
    {
        return $this->morphOne(Embedding::class, 'embeddable');
    }
}
