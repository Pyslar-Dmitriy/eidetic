# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

### Docker (preferred for full stack)
```bash
docker compose up -d          # starts app, nginx (port 8085), postgres, redis, opensearch, dashboards
docker compose exec app bash  # shell into PHP container
```

### Testing
```bash
composer test                          # clears config then runs all tests
php artisan test --filter TestName     # run a single test
php artisan test tests/Unit/...        # run a specific file
```
Tests use SQLite in-memory DB — no Docker required for tests.

### Code style
```bash
./vendor/bin/pint   # Laravel Pint (PSR-12 based)
```

## Architecture

This is a **Laravel 12 API** (PHP 8.2+) with no frontend beyond Vite-compiled assets. Authentication uses Laravel Sanctum (token-based). The codebase is structured as **domain modules** under `app/Modules/`, not standard Laravel directories. Modules should communicate with each other only via actions.

## Main idea of the project

This API is aimed at providing a simple and efficient way to save and analyze content for later search.
The search will be carried out using ordinary human phrases, not keywords, that is, it will be carried out according to meaning.
Search should support multiple languages. So that the user speaks one language, saves in a second, and can find in a third.
The pivot language is English – every saved item will be translated into English.

**Save time:** original text → English translation → English analysis (summary, tags, etc.) → English embeddings → OpenSearch index

**Search time:** user phrase (any language) → translate to English → embed → vector search against English embeddings → return original `SavedItem` records (with original-language content)

### Module structure

```
app/Modules/
├── Auth/          – User registration, login, Sanctum token management
├── Vault/         – Core domain: saving and managing user content (SavedItem)
├── Extractor/     – LLM-based analysis of saved items (OpenAI)
└── Search/        – OpenSearch indexing and querying
```

Each module owns its own Controllers, Models, DTOs, Actions, Jobs, Requests, Resources, and `routes.php`. Routes are included from `routes/api.php`.

### Core data flow

1. User saves content via `POST /api/saved-items/{text|picture|page}`
2. A `SavedItem` record is created (polymorphic `source` relation pointing to e.g. `Text`)
3. `AnalyzeSavedItemJob` dispatches to the queue → `LLMService` (OpenAI) → produces `AnalysisReport` → `UpdateSavedItemWithReportData` action updates the record
4. `IndexSavedItemJob` indexes the item in OpenSearch via `IndexSavedItemJob`

### Key models
- **`SavedItem`** — central entity; `source_type`/`source_id` polymorphic relation to content types (currently only `Text`); has `analysis_status` and `index_status` lifecycle fields; soft-deletes trigger removal from OpenSearch index
- **`Text`** — concrete content type; morph map key: `'text'`
- **`User`** — standard Sanctum-authenticated user

### Service bindings (`AppServiceProvider`)
| Interface | Implementation |
|---|---|
| `LLMService` (abstract) | `OpenAIService` |
| `VaultInterface` | `Vault` |
| `SearchEngineInterface` | `OpenSearch` |
| `OpenSearch\Client` | Built by `SearchEngineServiceProvider` (deferred) |

### Infrastructure (Docker)
- **nginx** → port `8085` (dev) → PHP-FPM (`app` container)
- **PostgreSQL 16** → port `5432`
- **Redis 7** → port `6381` (queue/cache)
- **OpenSearch 2** → port `9200`; configured via `config/opensearch.php`
- **OpenSearch Dashboards** → port `5601`

### Test credentials
For API calls
See .env file (TEST_CREDENTIALS_EMAIL, TEST_CREDENTIALS_PASSWORD)

### Instructions
- If you cannot find the answer in the provided files, say 'I don't know'. Do not guess.
- Never make assumptions about code structure or file contents without reading them first.
- If a command, URL, or identifier is not explicitly provided in the context, do not generate it.
- When in doubt, stop and ask the user.
- Before modifying code, read the file, summarize the existing logic, and explain your changes.
