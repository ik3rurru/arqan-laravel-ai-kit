<?php

namespace Arqan\AiKit\Tests\Fixtures;

use Arqan\AiKit\Concerns\HasEmbeddings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $body
 * @property string $color
 * @property-read float $similarity
 */
class Note extends Model
{
    use HasEmbeddings, SoftDeletes;

    protected $guarded = [];

    public function toEmbeddingText(): string
    {
        return $this->body;
    }
}
