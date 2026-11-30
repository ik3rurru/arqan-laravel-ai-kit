<?php

namespace Arqan\AiKit\Tests\Fixtures;

use Arqan\AiKit\Concerns\HasEmbeddings;
use Illuminate\Database\Eloquent\Model;

/**
 * Another model over the same table, without soft deletes.
 *
 * @property int $id
 * @property string $body
 */
class PlainNote extends Model
{
    use HasEmbeddings;

    protected $table = 'notes';

    protected $guarded = [];

    public function toEmbeddingText(): string
    {
        return "plain {$this->body}";
    }
}
