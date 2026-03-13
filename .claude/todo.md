# Hybrid Search — Gaps & Roadmap

## Summary of gaps

| Gap | Impact |
|---|---|
| OpenSearch index has no mappings (field types, analyzers) | High — affects all lexical search quality |
| Keyphrases extracted by LLM but not indexed in OpenSearch | High — high-precision field being discarded |
| No embedding generation pipeline exists | High — no vector search possible without it |
| No dense_vector field in index mapping | High — prerequisite for knn |
| Multilingual embedding model not chosen | Medium — determines cross-lingual quality ceiling |
| Hybrid scoring/ranking strategy undefined | Medium — BM25 + vector score combination needed |
| Query-side language detection + translation | Medium — required for cross-lingual Option A path |
| Tag/category names (not slugs) not indexed | Low-medium |
| LLM confidence scores on tags/categories unused | Low — could improve precision |

**Cross-lingual strategy chosen: Option A — query translation at search time**
Detect query language → translate to English via LLM → search English fields.
Simple to implement given OpenAI is already in the stack. Can be upgraded to
multilingual embeddings (Option B) later without changing stored data.

---

## Phased plan

### Phase 1 — Index foundations
*Goal: Make lexical search actually work correctly.*

- Define explicit OpenSearch index mappings:
  - `title`, `summary` → `text` with `english` analyzer
  - `title_original`, `summary_original` → `text` with `standard` analyzer (or per-language if `language_original` is known)
  - `language_original`, `source_type`, `user_id`, tags, categories → `keyword`
  - `content` → `text` with `standard` analyzer, stored separately (large field)
  - `created_at`, `updated_at` → `date`
  - Add `keyphrases` as `text` (keyword array) field
  - Add `dense_vector` field (knn) for future embeddings
- Add `keyphrases` to `SearchDocumentDTO` (they are extracted but currently dropped)
- Add tag `name` / `name_original` and category `name` / `name_original` to indexed document (currently only slugs are indexed)
- Add index migration: drop and recreate index with new mappings (or use index alias + reindex strategy)

**Files:** `app/Modules/Search/Services/OpenSearch.php`, `app/Modules/Search/DTOs/SearchDocumentDTO.php`

---

### Phase 2 — Search endpoint
*Goal: Implement the actual search query path.*

- Implement `SearchEngineInterface::search()` in `OpenSearch`
- Support basic multi-field BM25 query across: `title`, `summary`, `keyphrases`, `tags`, `categories`, `content`
- Boost order: keyphrases > title > summary > tags/categories > content
- Add `GET /api/search?q=...` route, controller, and request validation
- Filter by `user_id` (all queries are per-user via routing)
- Return paginated `SavedItem` results (reuse `SavedItemResource`)

**Files:** `app/Modules/Search/`, new controller + route in `routes/api.php`

---

### Phase 3 — Cross-lingual search (Option A)
*Goal: Let users search in any language over their saved content.*

- Add a lightweight query preprocessing step before search:
  1. Detect query language (can reuse OpenAI, or use a fast library like `lingua`)
  2. If query is not English, translate it to English via LLM
  3. Run translated query against English fields (`title`, `summary`, `keyphrases`)
  4. Optionally run original query against `title_original`, `summary_original` in parallel and merge results
- Cache translations (Redis) keyed by `hash(query + lang_pair)` to avoid repeated LLM calls
- Add `detected_language` to search response metadata for debugging/transparency

**Files:** new `QueryTranslationService` in `app/Modules/Search/Services/`, wired into search controller

---

### Phase 4 — Vector search & hybrid scoring
*Goal: Add semantic retrieval alongside BM25.*

- Choose embedding model: OpenAI `text-embedding-3-large` (already configured) or VoyageAI `voyage-multilingual-2`
- Generate embedding at index time:
  - Input: concatenated English `title` + `summary` + `keyphrases` (compact, clean signal)
  - Store in `dense_vector` field in OpenSearch (preferred over pgvector for hybrid queries)
- Generate embedding at query time (after optional translation from Phase 3)
- Use OpenSearch `hybrid` query: combine BM25 score + knn score with configurable weights
- Add embedding generation job or hook it into `IndexSavedItemJob`
- Consider storing raw embedding vector in `saved_items` table for reindexing without re-calling the embedding API

**Files:** new `EmbeddingService` in `app/Modules/Extractor/` or `app/Modules/Search/`, `IndexSavedItemJob`, `SearchDocumentDTO`

---

### Phase 5 — Relevance tuning & quality
*Goal: Make search results actually good.*

- Use tag/category confidence scores (already returned by LLM, currently ignored) to weight indexed fields
- Implement `updateDocument()` in `OpenSearch` — currently a TODO; needed when re-analysis runs
- Add `needs_review` filter: optionally exclude items where `analysis_status = needs_review` from search
- Experiment with BM25 vs knn weight ratios using real queries
- Consider per-language analyzer routing using `language_original` field (index-time language detection already done)
