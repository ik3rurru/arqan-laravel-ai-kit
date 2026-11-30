# Laravel AI Kit

[![CI](https://github.com/ik3rurru/arqan-laravel-ai-kit/actions/workflows/ci.yml/badge.svg)](https://github.com/ik3rurru/arqan-laravel-ai-kit/actions/workflows/ci.yml)

Add semantic search to an existing Laravel app, without touching its tables.

> **Status: work in progress.** v0.1 is under development and there is nothing to install yet.

## Requirements

- PHP 8.3 or later
- Laravel 12.47 or later, or 13
- PostgreSQL 15 or later with pgvector 0.8 or later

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
- **Switching drivers** makes every stored vector outdated. Run `ai-kit:index` again.
- **Key types.** The table follows the morph key type of your app. With UUID keys,
  call `Schema::morphUsingUuids()` before migrating. One app cannot mix key types.
- **Relations** used in `toEmbeddingText()` should be in the model's `$with`, so
  that bulk indexing does not run a query per record.
- **Long texts** are cut at `max_text_length` characters (20,000 by default).
- **Soft-deleted** records keep their vector, so restoring them is free.

## Development

Docker is the only thing you need on your machine:

```bash
docker compose run --rm php composer install
docker compose run --rm php composer check   # Pint, PHPStan and PHPUnit
```

Set `PHP_VERSION=8.4` and run `docker compose build php` to switch PHP versions.

## License

[MIT](LICENSE)
