<?php

namespace Arqan\AiKit\Jobs;

use Arqan\AiKit\Models\Embedding;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;

class GenerateEmbedding implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 60, 300, 900];

    public bool $deleteWhenMissingModels = true;

    public Model $model;

    public function __construct(Model $model)
    {
        $this->model = $model->withoutRelations();
    }

    public function handle(): void
    {
        Embedding::sync($this->model->newCollection([$this->model]));
    }
}
