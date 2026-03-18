# Changelog

## Phase 6 — Content Management CRUD
_2026-03-18_

The app was write-only before this phase. Phase 6 adds full CRUD for saved items.

### New endpoints

| Method | Path | Description |
|---|---|---|
| GET | /saved-items | Paginated list with filters |
| GET | /saved-items/{id} | Single item, full detail |
| GET | /saved-items/{id}/status | Poll analysis_status + index_status |
| PATCH | /saved-items/{id} | Update user_description / user_keywords → triggers re-embed + re-index |
| DELETE | /saved-items/{id} | Soft-delete → removes from OpenSearch |

### List filters
`type`, `tag` (slug), `category` (slug), `needs_review` (bool), `sort` (created_at_asc / created_at_desc), `page`, `per_page` (max 100, default 20).

### Schema changes
- `saved_items.user_description` — longText, nullable
- `saved_items.user_keywords` — JSON array, nullable
- Migration: `2026_03_18_000000_add_user_fields_to_saved_items_table`

### Embedding change
`EmbeddingService::buildText()` now prepends `user_description` and `user_keywords` to the embedding input (order: user_description → user_keywords → title → summary → keyphrases → tags → categories). Changing these fields via PATCH nullifies `embedding` and re-dispatches `IndexSavedItemJob`.

### New files
- `app/Modules/Vault/Controllers/ListSavedItemsController.php`
- `app/Modules/Vault/Controllers/GetSavedItemController.php`
- `app/Modules/Vault/Controllers/GetSavedItemStatusController.php`
- `app/Modules/Vault/Controllers/UpdateSavedItemController.php`
- `app/Modules/Vault/Controllers/DeleteSavedItemController.php`
- `app/Modules/Vault/Actions/External/UpdateSavedItemAction.php`
- `app/Modules/Vault/Requests/ListSavedItemsRequest.php`
- `app/Modules/Vault/Requests/UpdateSavedItemRequest.php`
- `database/migrations/2026_03_18_000000_add_user_fields_to_saved_items_table.php`

### Bug fix (surfaced by new tests)
- `config/opensearch.php`: `OPENSEARCH_PASSWORD` now defaults to `''` instead of `null`. The `SearchEngineServiceProvider` calls `Config::string('opensearch.password')` which throws `InvalidArgumentException` on null. This caused ALL tests to fail. The real password is still injected via the Docker env in production; the default only matters for testing environments where OpenSearch is not configured.

### Modified files
- `app/Modules/Vault/Models/SavedItem.php` — added `user_description`, `user_keywords` to fillable; added `analysis_status` + `user_keywords` casts
- `app/Modules/Vault/Resources/SavedItemResource.php` — expanded to include all fields (title_original, summary, summary_original, language_original, user_description, user_keywords, index_status, analyzed_at, indexed_at); removed stale `excerpt` field
- `app/Modules/Search/Services/EmbeddingService.php` — user fields prepended in `buildText()`
- `app/Modules/Vault/routes.php` — all new routes registered
- `CLAUDE.md` — updated routes table and SavedItem model description