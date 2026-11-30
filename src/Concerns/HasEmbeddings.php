<?php

namespace Arqan\AiKit\Concerns;

use Arqan\AiKit\Contracts\EmbeddingProvider;
use Arqan\AiKit\Jobs\GenerateEmbedding;
use Arqan\AiKit\Models\Embedding;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/** @mixin Model */
trait HasEmbeddings
{
    /** The text to index. Along with search queries, this is all that is sent to the provider. */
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

    /**
     * Order by meaning, closest first. Each result carries its cosine similarity
     * (1 is identical) in the "similarity" attribute.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeSemanticSearch(Builder $query, string $text): Builder
    {
        $text = Embedding::prepare($text);

        if ($text === '') {
            return $query->whereRaw('false');
        }

        $provider = app(EmbeddingProvider::class);
        [$vector] = $provider->embed([$text]);

        // Conditions are applied while the index is scanned. By default pgvector stops
        // after 40 candidates, so a selective condition would leave almost no results.
        // It is a SELECT so that it runs on the connection that will run the search.
        $query->getConnection()->select("select set_config('hnsw.iterative_scan', 'strict_order', false)");

        // Only these two aliased columns are exposed, so conditions on "id" or
        // "created_at" still refer, unambiguously, to the searched model.
        $embeddings = Embedding::query()
            ->select(['embeddable_id as ai_kit_id', 'embedding as ai_kit_vector'])
            ->where('embeddable_type', $this->getMorphClass())
            ->where('model', $provider->model());

        if ($query->getQuery()->columns === null) {
            $query->select($this->qualifyColumn('*'));
        }

        return $query
            ->joinSub($embeddings, 'ai_kit', 'ai_kit.ai_kit_id', '=', $this->getQualifiedKeyName())
            ->selectRaw('1 - (ai_kit.ai_kit_vector <=> ?) as similarity', [json_encode($vector, JSON_THROW_ON_ERROR)])
            ->withCasts(['similarity' => 'float'])
            ->orderByVectorDistance('ai_kit.ai_kit_vector', $vector);
    }
}
