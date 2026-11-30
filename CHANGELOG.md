# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

- Package skeleton with service provider auto-discovery.
- `EmbeddingProvider` contract with `mistral` and `fake` drivers, selected by
  `AI_KIT_DRIVER`. Apps can register their own driver.
- Configurable Mistral endpoint and model (`AI_KIT_MISTRAL_URL`, `AI_KIT_MISTRAL_MODEL`),
  which makes it possible to use the EU endpoint.
- `ProviderException` for provider failures. It never exposes the API key.
- `ai_kit_embeddings` polymorphic table with an HNSW cosine index.
- `HasEmbeddings` trait: indexes a model in the background when its text changes.
- `ai-kit:index` command: indexes existing records in batches, and can be resumed.
- `semanticSearch()` query scope: orders models by meaning, with a `similarity`
  attribute, and combines with any Eloquent condition.
- Demo CRM (Laravel, Inertia, Vue 3 and TypeScript) comparing both searches.
- Docker development environment (PHP and PostgreSQL with pgvector).
- CI: Pint, PHPStan level 6, and PHPUnit on PHP 8.3/8.4 and Laravel 12/13.
