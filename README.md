# Laravel AI Kit

[![CI](https://github.com/ik3rurru/arqan-laravel-ai-kit/actions/workflows/ci.yml/badge.svg)](https://github.com/ik3rurru/arqan-laravel-ai-kit/actions/workflows/ci.yml)

Add semantic search to an existing Laravel app, without touching its tables.

> **Status: work in progress.** v0.1 is under development and there is nothing to install yet.

## Requirements

- PHP 8.3 or later
- Laravel 12 or 13
- PostgreSQL 15 or later with pgvector 0.8 or later

## Development

Docker is the only thing you need on your machine:

```bash
docker compose run --rm php composer install
docker compose run --rm php composer check   # Pint, PHPStan and PHPUnit
```

Set `PHP_VERSION=8.4` and run `docker compose build php` to switch PHP versions.

## License

[MIT](LICENSE)
