<?php

namespace App\Models;

use Arqan\AiKit\Concerns\HasEmbeddings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Note extends Model
{
    use HasEmbeddings;

    protected $guarded = [];

    public function toEmbeddingText(): string
    {
        return $this->body;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    /** What most apps already have: every word of the query must appear, literally. */
    public function scopeKeywordSearch(Builder $query, string $text): Builder
    {
        foreach (preg_split('/\s+/', $text, flags: PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where('body', 'ilike', '%'.addcslashes($word, '\\%_').'%');
        }

        return $query;
    }
}
