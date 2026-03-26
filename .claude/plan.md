# API Development Plan

_Last updated: 2026-03-14_

---

## Current state (what's done)

- Auth: register, login, logout (Sanctum token)
- Save text: POST /saved-items/text — creates SavedItem + Text, dispatches async analysis
- LLM analysis: title, summary, tags, categories, keyphrases, needs_review flag, language detection
- OpenSearch indexing: hybrid BM25+kNN (0.3/0.7), cosine similarity, 3072-dim embeddings
- Semantic search: GET /search — multi-language, translates query to English, returns ranked results
- Multi-language: save in any language, search in any language, pivot = English

---

## Key product decisions

| Topic | Decision |
|---|---|
| Page saving | Backend scrapes URL; clients send URL only |
| Page snapshot | Future paid feature: store full HTML/CSS copy server-side (offline archive) |
| Picture analysis | Visual analysis (primary) + OCR + EXIF metadata |
| Duplicate URLs | 409 Conflict response; client confirms to update |
| LLM tags/categories | Read-only; LLM is authoritative |
| User organization | **User Directories** — nested folders; one item can appear in multiple directories |
| User description | Optional at save time; always editable later; triggers re-index on change |
| needs_review trigger | Low LLM confidence only (for now) |
| needs_review workflow | User adds description + user_keywords; triggers re-indexing |
| Search scope | Only items with analysis_status = done or needs_review |
| user_description embedding | Prepended to embedding text (not a separate vector); BM25 handles exact-match naturally |
| Fallback LLM | Gemini 2.0 Flash (cost-effective, good structured output, supported by laravel/ai) |
| Analysis retry | Auto-retry (max 3, exponential backoff) → fallback LLM on exhaustion |
| SaaS tiers | Deferred — measure resource usage first |
| Multi-tenancy | User-scope only; sharing is far-future, not in scope |

---

## Data model additions needed

### `saved_items` — new fields
- `user_description` (longText, nullable) — user's own notes in their language
- `user_description_en` (longText, nullable) — English translation of user_description; used for embedding
- `user_keywords` (JSON array, nullable) — user-supplied keywords in their language
- `user_keywords_en` (JSON array, nullable) — English translations of user_keywords; used for embedding

### `directories` table (new)
```
id, user_id (FK), name, slug, parent_id (nullable FK → directories.id), timestamps
```
- Nested (parent_id), flat if parent_id is null
- Unique: (user_id, slug)

### `saved_items_directories` pivot (new)
```
saved_item_id (FK), directory_id (FK) — composite PK, cascade deletes
```

---

## Embedding strategy

Current embedding input: `title + summary + keyphrases + tag names + category names`

Updated embedding input (order matters — earlier tokens weighted slightly more):
```
[user_description_en if set] [user_keywords_en if set] title summary keyphrases tag names category names
```

All embedding inputs are in English (the pivot language). User metadata is translated to English at PATCH time via `TextTranslationAgent` (Extractor module) before being stored in `user_description_en`/`user_keywords_en`. The `_en` fields fall back to the originals in `EmbeddingService` if translation is somehow absent. BM25 side of hybrid search handles exact keyword matches even without vector proximity.

When user_description or user_keywords change → translate to English → re-embed + re-index automatically.
Separate vector fields: not planned (doubles query complexity; revisit if search quality data warrants it).

---

## Phases

### Phase 6 — Content Management CRUD
_The app is currently write-only._

**New endpoints:**
```
GET    /saved-items                   paginated list with filters
GET    /saved-items/{id}              single item, full detail (tags, categories, directories)
DELETE /saved-items/{id}              soft-delete → removes from OpenSearch
GET    /saved-items/{id}/status       poll analysis_status + index_status
PATCH  /saved-items/{id}             update user_description / user_keywords → triggers re-index
```

**List filters (v1):**
- `type` (text, picture, page)
- `tag` (slug)
- `category` (slug)
- `needs_review` (bool)
- `sort` (created_at desc default)
- `page`, `per_page`

_Directory filter added in Phase 9._

**Notes:**
- Add `user_description`/`user_description_en` and `user_keywords`/`user_keywords_en` to migration, SavedItemResource, PATCH request
- On PATCH: translate user_description and user_keywords to English via TextTranslationAgent (Extractor) → store _en variants → re-embed using _en fields only
- PATCH triggers re-embed + re-index via a job (same IndexSavedItemJob)
- Verify soft-delete → OpenSearch removal works end-to-end
- Status endpoint critical for clients to poll after saving

### Phase 7 — Pre-moderation Layer
_Screen all incoming content before it reaches the LLM analysis pipeline. Must be in place before page saving opens the door to arbitrary internet content._

**Why early:** one bad actor submitting flagged content repeatedly can get the OpenAI API account suspended, taking down analysis for all users. Pre-moderation prevents flagged content from ever reaching GPT-4 or Gemini.

**Pipeline change** — insert moderation check in `SaveTextAction` (and equivalent for Page/Picture) before dispatching `AnalyzeSavedItemJob`:
```
Save content → ModerationService::check() → flagged? → reject (422) + log strike → clean? → AnalyzeSavedItemJob
```

**New: `ModerationService`** (`app/Modules/Vault/Services/ModerationService.php`)
- Calls OpenAI Moderation API (`omni-moderation-latest`) — free, no token cost
- Returns: clean / flagged (with categories: harassment, hate, self-harm, sexual, violence, etc.)
- For pictures (Phase 8): also runs PhotoDNA / NCMEC hash check before vision analysis

**New: `moderation_strikes` table**
```
id, user_id (FK), saved_item_type, content_snippet (truncated, for audit), categories (JSON), created_at
```
- Keeps an audit trail without storing the full flagged content
- Auto-suspend account after configurable N strikes (e.g. 3); store threshold in config

**New: `ModerationStatus` enum** on `SavedItem` (or separate field)
- `clean` (default, not stored — null means clean)
- `flagged` — rejected at gate, item not created
- Could also store moderation result on the item for audit purposes

**Config additions** (`config/moderation.php`):
```php
'provider'         => 'openai',          // openai (only for now)
'model'            => 'omni-moderation-latest',
'auto_suspend_at'  => 3,                 // strikes before account suspension
'log_snippet_len'  => 200,               // chars to keep for audit
```

**Notes:**
- `SaveTextRequest` returns 422 with a generic "content violates terms of service" message (don't reveal which category triggered it)
- No analysis job is dispatched for flagged content — it never touches the LLM
- Picture saving (Phase 9) adds a second check: NCMEC hash matching before ModerationService

### Phase 8 — Web Page Saving  _(was 7)_
_Clients send URL; backend fetches and parses._

**Flow:**
1. Client sends `{ url: "..." }`
2. Server checks `(user_id, url)` unique constraint → 409 if duplicate (return existing item + update prompt)
3. Guzzle fetches URL, extracts title + body text (basic HTML parser, no headless browser for MVP)
4. Creates `Page` model + `SavedItem`, dispatches AnalyzeSavedItemJob — same pipeline as text
5. JS-rendered pages degrade gracefully (content may be sparse)

**New model: `Page`** (morph key: `'page'`)
- Fields: `url`, `content` (longText), `fetched_at`, `http_status`, `title_original`
- Unique: `(user_id, url)`

**Future (paid tier):** Page snapshot — inline all CSS/images, store as static `.html` file in S3.
Served from storage if original URL becomes unavailable.

### Phase 9 — Picture Saving  _(was 8)_
_Upload image → vision analysis + OCR + EXIF → same pipeline as text._

**Analysis:**
1. Vision LLM: describe image (primary) — implemented via `LLMService::analyzeImage()` (currently abstract stub)
2. OCR: extract any text visible in the image (can be part of vision prompt)
3. EXIF: date, GPS, camera model — stored in `exif_data` JSON field

**New model: `Picture`** (morph key: `'picture'`)
- Fields: `storage_path`, `mime_type`, `size`, `width`, `height`, `exif_data` (JSON)
- File storage: S3 or local disk (configurable)

### Phase 10 — User Directories  _(was 9)_
_User-managed nested folders, separate from LLM categories._

**New endpoints:**
```
GET    /directories                              list (tree or flat with parent_id)
POST   /directories                             create { name, parent_id? }
PATCH  /directories/{id}                        rename / move (change parent_id)
DELETE /directories/{id}                        delete; items stay, just unlinked
POST   /saved-items/{id}/directories            assign to directory { directory_id }
DELETE /saved-items/{id}/directories/{dirId}    remove from directory
```

**Add to list filter (Phase 6 endpoint):** `directory_id`

### Phase 11 — Needs-Review Workflow  _(was 10)_
_User completes metadata for items the LLM couldn't confidently analyze._

**Flow:**
1. LLM returns `needs_review: true` → item has `analysis_status = needs_review`
2. User patches item with `user_description` + `user_keywords`
3. PATCH triggers re-embed + re-index → item becomes searchable
4. Item remains `needs_review` status (it's organizational, not a blocker for search)

**PATCH /saved-items/{id} accepts:**
- `user_description` (text, nullable)
- `user_keywords` (string array, nullable)

### Phase 12 — Analysis Reliability  _(was 11)_
_Retry failed jobs; fall back to Gemini 2.0 Flash if OpenAI is unavailable._

**Retry logic:**
- AnalyzeSavedItemJob: max 3 attempts, exponential backoff (Horizon `tries` + `backoff`)
- Attempt 1–2: OpenAI
- Attempt 3: Gemini 2.0 Flash (fallback)
- All attempts exhausted: set `analysis_status = failed`, emit failed job event

**Fallback implementation:**
- Add `fallback_provider` + `fallback_model` to `config/ai.php`
- LLMService catches provider exceptions, retries with fallback on final attempt
- `laravel/ai` supports Gemini — mostly config + service layer change

**New endpoints:**
```
POST /saved-items/{id}/reanalyze    manual re-trigger (resets to pending, dispatches job)
POST /saved-items/{id}/reindex      manual re-index only (skips analysis)
```

---

## Legal & compliance

> Not a substitute for real legal advice. Consult a lawyer before launch.

### Liability for user content

The app is a **private content store** — content is visible only to the owner, there is no public distribution or user-to-user sharing. This is closer to cloud storage than a social platform, which significantly reduces liability exposure.

Key protections to put in place:

- **Terms of Service**: explicitly prohibit illegal content; grant unilateral right to terminate accounts; limit platform liability (tool provider, not content endorser)
- **Privacy Policy**: required for GDPR (EU) and CCPA (California); must disclose third-party subprocessors (OpenAI, Gemini) and data retention policy
- **DMCA agent** (if US-incorporated): register with the Copyright Office (~$6/year) for safe harbor against copyright claims
- **Audit log**: record when items were saved and from which IP; retain for 90–180 days

### LLM moderation risk — architecture concern

User content is sent to OpenAI (and Gemini as fallback) for analysis. This creates two risks:

1. **API account termination**: repeated submission of flagged content will get the API account suspended
2. **CSAM mandatory reporting**: OpenAI is legally required to report child sexual abuse material to NCMEC — and the report names the API account (i.e., you)

**What LLMs do NOT routinely report to authorities:** most other illegal content (drug discussions, piracy, extremist text) results in request refusal/account action, not law enforcement referral. CSAM is the primary mandatory reporting trigger.

**Solution: pre-moderation layer before LLM analysis**

Add a `ModerateContentJob` step (or inline check in `SaveTextAction`) before dispatching `AnalyzeSavedItemJob`:

```
Save content → OpenAI Moderation API (free) → flagged? reject save + log → clean? → AnalyzeSavedItemJob
```

- OpenAI's Moderation API (`omni-moderation-latest`) is free and returns categories: harassment, hate, self-harm, sexual, violence, etc.
- If flagged: reject the request (422), log the event, increment a strike counter on the user account
- Configurable threshold: auto-terminate accounts after N strikes
- Flagged content never reaches GPT-4 or Gemini

**Also applies to picture saving (Phase 8):** PhotoDNA or NCMEC hash-matching for images (free for qualifying services) before any LLM vision analysis.

### Privacy / data subprocessors

Your Privacy Policy must disclose that content is sent to OpenAI and Google (Gemini) for processing. Both have data processing agreements (DPAs) available — required for GDPR compliance. OpenAI does not train on API inputs by default, but users should know content leaves your server.

### Practical priority order

| When | Action |
|---|---|
| Before first user | Write ToS + Privacy Policy (Termly or Iubenda for bootstrap; lawyer before scaling) |
| Before first user | Implement pre-moderation layer (OpenAI Moderation API) |
| Before launch | Register DMCA agent (if US) |
| Before Phase 8 | Integrate PhotoDNA / NCMEC hash matching for image uploads |
| At scale | GDPR DPA with OpenAI + Google; consider legal counsel for jurisdiction |

---

## Technical debt (no specific phase)

- `VaultInterface` is empty — populate or remove
- `Vault.php` implementation is empty — populate or remove
- Test coverage thin (only Search module has meaningful tests)
- No feature test for full save → analyze → index → search flow
- `SavePictureController` / `SavePageController` are stubs
