# Laravel AI Kit

[![CI](https://github.com/ik3rurru/arqan-laravel-ai-kit/actions/workflows/ci.yml/badge.svg)](https://github.com/ik3rurru/arqan-laravel-ai-kit/actions/workflows/ci.yml)

Add semantic search to an existing Laravel app, without touching its tables.

> **Status: work in progress.** Drivers, indexing and searching work and are tested.
> See the [roadmap](#roadmap) for what is left. There is no tagged release yet.

## Requirements

- PHP 8.3 or later
- Laravel 12.47 or later, or 13
- PostgreSQL 15 or later with pgvector 0.8 or later

## Demo

A small CRM with invented data that compares the keyword search most apps have with
semantic search, side by side. It needs Docker and nothing else, not even an API key:

```bash
cd demo
docker compose up   # then open http://localhost:8000
```

![The demo in simulated mode. The query "retrazos en las entregas", with a typo, finds nothing by keywords and several notes by similarity.](docs/demo.png)

The interface and the notes are in Spanish. The screenshot shows **simulated mode**: the
`fake` driver copes with the typo in "retrazos" (delays) because it compares spelling,
but it does not understand meaning. For real semantic search, set `AI_KIT_DRIVER=mistral`
and your key in `demo/.env`, then run `docker compose restart app`.

## Example

```php
class Note extends Model
{
    use HasEmbeddings;

    public function toEmbeddingText(): string
    {
        return $this->body;
    }
}

$notes = Note::where('customer_id', $customer->id)
    ->semanticSearch('angry customer')
    ->take(10)
    ->get();

$notes->first()->similarity; // cosine similarity; 1 is identical
```

## Drivers

`AI_KIT_DRIVER` chooses where vectors come from. See [`.env.example`](.env.example)
for every variable.

| Driver | Network | Key | Good for |
|---|---|---|---|
| `mistral` (default) | Yes | `AI_KIT_MISTRAL_KEY` | Real semantic search |
| `fake` | No | None | Tests, CI and trying the package out |

**The `fake` driver does not understand meaning.** It hashes groups of three letters,
so it is deterministic and scores texts by the wording they share: "delay" is close to
"delays", but "angry" and "upset" are unrelated.

A missing key is an error. The package never falls back to `fake` on its own, because
that would silently fill your database with meaningless vectors.

### Your own driver

Implement `EmbeddingProvider` and register it, usually in `AppServiceProvider::boot()`:

```php
app(AiKitManager::class)->extend('ollama', fn ($app) => new OllamaProvider(/* ... */));
```

Then set `AI_KIT_DRIVER=ollama`. Inside that closure `$this` is the manager, as in
every Laravel manager.

### Where your data goes

Only the text returned by `toEmbeddingText()`, and later the search queries, leave
your server. With `mistral` they go to Mistral AI:

- The default endpoint, `api.mistral.ai`, is global. Mistral
  [does not commit to a location](https://docs.mistral.ai/inference/regional-inference) for it.
- To have requests processed in the EU, set `AI_KIT_MISTRAL_URL=https://api.eu.mistral.ai/v1`.
  Mistral charges extra for regional endpoints, and the models on offer vary by region,
  so check that yours is available.
- To send nothing at all, use `fake` or a driver of your own for a local model.

## Indexing models

Add the trait and say which text to index:

```php
use Arqan\AiKit\Concerns\HasEmbeddings;

class Note extends Model
{
    use HasEmbeddings;

    public function toEmbeddingText(): string
    {
        return "{$this->title}\n{$this->body}";
    }
}
```

From then on, saving a note queues a job that updates its embedding. The provider
is only called when the text has changed. To index the records you already have:

```bash
php artisan ai-kit:index "App\Models\Note"
```

Good to know:

- **Use a real queue.** With the `sync` driver, saving a record waits for the
  provider, and fails if the provider does.
- **Mass updates** (`Note::where(...)->update(...)`) fire no model events. Run
  `ai-kit:index` afterwards. It only processes what changed.
- **Switching drivers or models** makes every stored vector outdated. Run
  `ai-kit:index` again.
- **Key types.** The table follows the morph key type of your app. With UUID keys,
  call `Schema::morphUsingUuids()` before migrating. One app cannot mix key types.
- **Relations** used in `toEmbeddingText()` should be in the model's `$with`, so
  that bulk indexing does not run a query per record.
- **Long texts** are cut at `max_text_length` characters (20,000 by default).
- **Soft-deleted** records keep their vector, so restoring them is free.

## Searching

`semanticSearch()` is a query scope, so it combines with `where()`, other scopes,
`paginate()`, `withTrashed()` and so on. Results come closest first.

- It only returns records that have an embedding from the **current** driver and model.
  After switching, it finds nothing until you run `ai-kit:index`.
- A blank query returns nothing and does not call the provider.
- There is no minimum similarity: the furthest records come last, but they do come.
  Use `take()`, or filter the results by `similarity`.
- Provider failures are thrown as `ProviderException`. It is safe to log: it never
  contains the API key or the response body.
- The search text and the vector are always sent to PostgreSQL as bound parameters.
- The models must live in the same database connection as `ai_kit_embeddings`.

**Performance.** Over 10,000 rows of random 1024-dimension vectors, on PostgreSQL 17 in
Docker on a development machine and without counting the provider: 2 ms for the 10 closest, 2.5 ms
with a condition that matches 1% of the rows, and 88 ms to return all 10,000 (medians).

**PgBouncer.** Searching sets `hnsw.iterative_scan` for the database session, so that
conditions do not drop results. In transaction pooling mode that setting may not reach
the search; set it for the whole database instead:
`ALTER DATABASE app SET hnsw.iterative_scan = 'strict_order'`.

## Roadmap

**v0.1**

- [x] Embedding drivers: `mistral`, `fake` and custom
- [x] Background and bulk indexing, stored in a table of its own
- [x] `Note::semanticSearch('angry customer')`, combined with any Eloquent condition
- [ ] `ai-kit:install`
- [x] Demo CRM in Vue 3: keyword search and semantic search side by side
- [ ] Check relevance with real Mistral vectors

**Later:** summaries and classification (v0.2), a copilot that cites its sources (v0.3),
and copilot actions with confirmation (v0.4).

## Development

Docker is the only thing you need on your machine:

```bash
docker compose run --rm php composer install
docker compose run --rm php composer check   # Pint, PHPStan and PHPUnit
```

Set `PHP_VERSION=8.4` and run `docker compose build php` to switch PHP versions.

## License

[MIT](LICENSE)
