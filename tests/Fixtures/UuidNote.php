<?php

namespace Arqan\AiKit\Tests\Fixtures;

use Arqan\AiKit\Concerns\HasEmbeddings;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $body
 */
class UuidNote extends Model
{
    use HasEmbeddings, HasUuids;

    protected $guarded = [];

    public function toEmbeddingText(): string
    {
        return $this->body;
    }
}
