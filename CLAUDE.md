# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

### Docker (preferred for full stack)
```bash
docker compose up -d          # starts app, nginx (port 8085), postgres, redis, opensearch, dashboards
docker compose exec app bash  # shell into PHP container
```

### Testing
Tests **must be run inside the app container**:
```bash
docker compose exec app composer test                         # clears config then runs all tests
docker compose exec app php artisan test --filter TestName    # run a single test
docker compose exec app php artisan test tests/Unit/...       # run a specific file
```
Tests use PostgreSQL (`eidetic_test` DB) — Docker is required for tests (see `.env.testing`).

### Code style
```bash
docker compose exec app ./vendor/bin/pint   # Laravel Pint (PSR-12 based)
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
├── Extractor/     – LLM-based analysis of saved items (OpenAI) + DeepL translation service
└── Search/        – OpenSearch indexing and querying
```

Each module owns its own Controllers, Models, DTOs, Actions, Jobs, Requests, Resources, and `routes.php`. Routes are included from `routes/api.php`.

### Detailed module contents

**Auth/**
- `Controllers/AuthController.php` — register, login, me, logout, logout-all
- `Models/User.php` — Sanctum user

**Vault/**
- `Actions/External/SaveTextAction.php` — creates SavedItem + Text, dispatches AnalyzeSavedItemJob
- `Actions/External/SearchDocumentIndexedAction.php` — marks item as indexed
- `Actions/Internal/UpdateSavedItemWithReportData.php` — attaches tags/categories from AnalysisReport
- `Controllers/` — SaveTextController (implemented), SavePictureController/SavePageController (stubs)
- `Models/` — SavedItem, Text, Tag, Category
- `Enums/` — AnalysisStatus, SourceType, ContentType, RenderMode
- `Requests/SaveTextRequest.php` — validates + auto-detects content type, returns SaveTextDTO

**Extractor/**
- `Agents/ContentAnalysisAgent.php` — Laravel AI structured output agent
- `DTO/AnalysisReport.php` — title, title_original, summary, summary_original, language, categories, tags, keyphrases, needs_review
- `Jobs/AnalyzeSavedItemJob.php` — sets PROCESSING → calls LLMService → UpdateSavedItemWithReportData → dispatches IndexSavedItemJob; on failure sets FAILED
- `Services/LLMService.php` (abstract), `OpenAIService.php`
- `Services/TranslationService.php` (interface), `DeepLTranslationService.php` — translates arbitrary text/keyword arrays to English via DeepL API; used by Vault's UpdateSavedItemAction

**Search/**
- `Controllers/SearchController.php`
- `DTO/SearchDocumentDTO.php`, `SearchQueryDTO.php`
- `Jobs/IndexSavedItemJob.php` — generates embedding if null, indexes in OpenSearch; handles soft-deleted items
- `Requests/SearchRequest.php` — validates q (1–512 chars), page, per_page, exclude_needs_review
- `Services/EmbeddingService.php` — builds embedding text from user_description_en+user_keywords_en+title+summary+keyphrases+tags+categories; 3072-dim via `text-embedding-3-large`
- `Services/QueryTranslationService.php` — English short-circuit via PatrickschurLanguageDetector, then DeepL API; caches 7 days
- `Services/PatrickschurLanguageDetector.php` — fast n-gram short-circuit for ASCII English (returns null for non-ASCII/short/low-confidence → falls through to DeepL)
- `OpenSearch.php` — hybrid BM25+kNN search (0.3/0.7 weights), cosine similarity, hnsw engine, min_score 0.3
- `SearchEngineServiceProvider.php` — deferred provider, builds OpenSearch\Client from config

### Core data flow

1. User saves content via `POST /api/saved-items/{text|picture|page}`
2. A `SavedItem` record is created (polymorphic `source` relation pointing to e.g. `Text`)
3. `AnalyzeSavedItemJob` dispatches to the queue → `LLMService` (OpenAI) → produces `AnalysisReport` → `UpdateSavedItemWithReportData` action updates the record
4. `IndexSavedItemJob` generates embedding (if null) → indexes the item in OpenSearch

### Key models

- **`SavedItem`** — central entity; `source_type`/`source_id` polymorphic relation (currently only `Text`); `analysis_status` (pending/processing/done/failed/needs_review) and `index_status` (pending/indexed) lifecycle fields; `embedding` (JSON, 3072-dim); `user_description`/`user_description_en` and `user_keywords`/`user_keywords_en` (original + DeepL-translated English) — user metadata stored in both languages; `_en` variants are what `EmbeddingService` uses; soft-deletes trigger removal from OpenSearch index
- **`Text`** — concrete content type; morph map key: `'text'`; stores `content`, `type` (ContentType enum), `size` (bytes), `render_mode`
- **`Tag` / `Category`** — user-scoped, store both English (`name`) and original-language (`name_original`) forms; unique by `(user_id, slug)`
- **`User`** — standard Sanctum-authenticated user

### Service bindings (`AppServiceProvider`)
| Interface | Implementation |
|---|---|
| `LLMService` (abstract) | `OpenAIService` |
| `VaultInterface` | `Vault` |
| `SearchEngineInterface` | `OpenSearch` |
| `LanguageDetectorInterface` | `PatrickschurLanguageDetector` |
| `TranslationService` | `DeepLTranslationService` |
| `DeepL\Translator` | Singleton built in `AppServiceProvider::register()` from `config/translation.php` |
| `OpenSearch\Client` | Built by `SearchEngineServiceProvider` (deferred) |

### API routes
| Method | Path | Controller | Auth |
|---|---|---|---|
| POST | /auth/register | AuthController::register | — |
| POST | /auth/login | AuthController::login | — |
| GET | /auth/me | AuthController::me | sanctum |
| POST | /auth/logout | AuthController::logout | sanctum |
| POST | /auth/logout-all | AuthController::logoutAll | sanctum |
| GET | /saved-items | ListSavedItemsController | sanctum |
| POST | /saved-items/text | SaveTextController | sanctum |
| POST | /saved-items/picture | SavePictureController (stub) | sanctum |
| POST | /saved-items/page | SavePageController (stub) | sanctum |
| GET | /saved-items/{id}/status | GetSavedItemStatusController | sanctum |
| GET | /saved-items/{id} | GetSavedItemController | sanctum |
| PATCH | /saved-items/{id} | UpdateSavedItemController | sanctum |
| DELETE | /saved-items/{id} | DeleteSavedItemController | sanctum |
| GET | /search | SearchController | sanctum |

### Infrastructure (Docker)
- **nginx** → port `8085` (dev) → PHP-FPM (`app` container)
- **PostgreSQL 16** → port `5432`; test DB: `eidetic_test`
- **Redis 7** → port `6381` (queue/cache, default queue driver)
- **OpenSearch 2** → port `9200`; configured via `config/opensearch.php`; index: `saved_items`
- **OpenSearch Dashboards** → port `5601`
- **Laravel Horizon** → monitors queues; access restricted by `HORIZON_AUTH_EMAILS`

### Key config values
- `config/opensearch.php`: `min_score=0.3`, `min_confidence=0.6` (tags/categories inclusion threshold)
- `config/ai.php`: default provider OpenAI, embedding model `text-embedding-3-large` (3072 dims), embedding caching disabled
- `config/translation.php`: `deepl_api_key` from `DEEPL_API_KEY` env var (free-tier key has `:fx` suffix — SDK auto-routes to free API host)
- Queue default: Redis

### Test credentials
For API calls see `.env` file (`TEST_CREDENTIALS_EMAIL`, `TEST_CREDENTIALS_PASSWORD`).

### Instructions
- If you cannot find the answer in the provided files, say 'I don't know'. Do not guess.
- Never make assumptions about code structure or file contents without reading them first.
- If a command, URL, or identifier is not explicitly provided in the context, do not generate it.
- When in doubt, stop and ask the user.
- Before modifying code, read the file, summarize the existing logic, and explain your changes.
- **Keep this file up to date.** Whenever something architecturally significant happens — new module, new service binding, schema change, new config value, changed data flow, or any other detail that would save future-Claude from having to re-explore the codebase — update CLAUDE.md immediately.
