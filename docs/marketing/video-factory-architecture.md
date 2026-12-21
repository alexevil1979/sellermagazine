# VaultKey Digital — AI Viral Video Factory Architecture

**Version:** 1.0 (Phase 1 Foundation)  
**Target Scale:** 1,000 unique, quality-scored 15-second YouTube Shorts scenarios for Grok Imagine  
**Integration:** Native Filament 3.2 module inside existing Laravel 11 repository

---

## 1. System Architecture & Data Flow

```mermaid
flowchart TD
    A["Batch JSON Sources (database/data/video_factory/)"] --> B["ScenarioImportService"]
    B --> C["ScenarioComplianceValidator (Safety & Rights)"]
    B --> D["ScenarioSimilarityService (Semantic Dedup & Fingerprint)"]
    B --> E["ScenarioQualityScorer (100-Point Rubric)"]
    C & D & E --> F[("vf_* Database Tables (MySQL / SQLite)")]
    F --> G["Filament 3 Admin Panel (AI Video Factory Group)"]
    G --> H["ScenarioVariantService (Duplicate / Localize / Rebuild Prompt)"]
    G --> I["ScenarioExportService (Grok TXT / JSON / CSV / MD)"]
    G --> J["Publishing Calendar (vf_publications — Manual Approval Gate)"]
    J --> K["YouTube Shorts Metrics (vf_publication_metrics)"]
    K --> L["VideoFactoryAnalyticsService (Min Sample Guard)"]
    L -->|"Informs Next Batch"| A
```

---

## 2. Database Schema (`vf_*` Prefix — Dual SQLite & MySQL Compatible)

No MySQL-only `ENUM` or `FULLTEXT` DDL is used; enum values are validated via PHP 8.2 Backed Enums (`VideoAdType`, `VideoScenarioStatus`, `VideoPublicationStatus`).

| Table | Purpose | Key Relations |
| :--- | :--- | :--- |
| `vf_categories` | 8 creative directions (A–H: Memes, Cinematic Parodies, Comedy, Celebrity Parody Archetypes, Real Life, Gaming, Sci-Fi, Premium Visual) | Has many `vf_genres`, `vf_scenarios` |
| `vf_genres` | 24 subgenres under creative directions | Belongs to `vf_categories` |
| `vf_audiences` | 15 target audience segments (age cohorts + interest groups) | Has many `vf_scenarios` |
| `vf_languages` | 6 supported languages (`en`, `ru`, `tr`, `ar`, `fa`, `zh`) with cultural notes & localized CTAs | Referenced by `vf_scenarios.language_code` |
| `vf_characters` | Persistent original character bible across 6 universes with appearance lock & rights notes | Many-to-many `vf_scenarios` via `vf_character_scenario` |
| `vf_campaigns` | Marketing campaigns with target ad-type mixes and product focus | Has many `vf_scenarios`, `vf_publications` |
| `vf_scenarios` | Core entity holding all 36 required scenario fields, `timeline_beats`, `grok_prompt`, YouTube Shorts metadata, scores, similarity, and compliance | Optional FK to `products` (`nullOnDelete`), `users` (`approved_by`, `created_by`) |
| `vf_character_scenario` | Pivot binding recurring characters to scenarios with `role_in_scene` | Cascade on scenario/character delete |
| `vf_publications` | Publishing calendar with mandatory admin approval before `published` status | Belongs to `vf_scenarios`, optional `vf_campaigns` |
| `vf_publication_metrics` | Post-publication YouTube Shorts performance snapshots | Belongs to `vf_publications` |

---

## 3. Core Services (`app/Services/VideoFactory/`)

| Service | Responsibility |
| :--- | :--- |
| `ScenarioComplianceValidator` | Flags fake celebrity endorsement claims, fabricated prices/discounts/guarantees, spam hashtags (>8), long in-image text demands in Grok prompts, and sets `synthetic_disclosure_required` for parody archetypes. |
| `ScenarioQualityScorer` | Evaluates 8 weighted criteria summing to **100 points**: Hook (20), Humor & Emotion (20), Visual Expression (15), Originality (15), 15s Clarity (10), Replay Potential (10), Ad Relevance (5), Grok Prompt Quality (5). Approval requires **≥ 75/100**. |
| `ScenarioSimilarityService` | Computes weighted token + trigram shingle similarity (EN/RU stopword-stripped) across `core_idea` (0.30), `plot_summary` (0.20), `hook_opening` (0.15), `punchline` (0.20), `dialogues` (0.10), `location + visual_style` (0.05). Generates SHA-256 `content_fingerprint` and flags candidates ≥ `0.45` similarity. |
| `ScenarioExportService` | Exports standalone pure Grok Imagine Prompt (zero commentary), full TXT brief, Markdown sheet, UTF-8 JSON, UTF-8 BOM CSV, and batch combined Grok prompt packs. |
| `ScenarioVariantService` | Clones a scenario into a fresh `Draft` idea (`source_scenario_id`), creates localized adaptation drafts for any of the 6 languages with culturally native CTA placeholders, and deterministically rebuilds English Grok prompts from structured fields. |
| `VideoFactoryAnalyticsService` | Produces dashboard KPIs, target vs actual ad-mix tracking (60/25/15), and post-publication rankings by genre, hook/structure, audience, language, and ad type with a minimum sample-size guard (`min_analytics_samples = 3`). |
| `ScenarioImportService` | Idempotently seeds `taxonomy.json`, `characters.json`, and `batches/*.json`, runs compliance + similarity + scoring automatically, links character pivots, and writes audit log entries. |

---

## 4. Admin Panel Integration (`/admin` → `AI Video Factory`)

RBAC: `video_factory.*` granted to `Super Admin` (`*`), `Administrator`, and `Manager`. `Support` and `Accountant` have no access.

1. **AI Video Factory** (`VideoFactoryDashboardPage`): KPIs, breakdowns by genre/audience/language/product/ad type, post-publication performance insights, and one-click Audit & Export actions.
2. **Scenarios** (`VfScenarioResource`): Full-text search, 11 filters, 6-tab editor, copy Grok prompt modal, copy YouTube pack, download JSON/TXT/MD/standalone prompt, duplicate, localize draft, regenerate prompt & re-score, submit/approve/mark-used actions, and bulk exports.
3. **Characters** (`VfCharacterResource`): Persistent character bible with visual reference lock, rights notes, and optional image upload (`public` disk → `vf-characters/`).
4. **Publishing Calendar** (`VfPublicationResource`): Manual approval gate before publishing + inline `MetricsRelationManager` for YouTube Shorts statistics.
5. **Campaigns** (`VfCampaignResource`): Campaign planning and target ad-mix tracking.

---

## 5. 1,000-Scenario Batch Roadmap

Full machine-readable matrix lives in [`database/data/video_factory/master_matrix.json`](../../database/data/video_factory/master_matrix.json).

- **Batch 1 (Phase 1 — Completed Here):** `batch_001_demo_30.json` — **30 benchmark scenarios** (`VK-SH-0001` to `VK-SH-0030`) with exact 5/5/5/5/5/5 genre spread, 18/8/4 ad mix, and all 6 languages represented.
- **Batches 2–21 (Phase 2 — After Review):** 20 batches of 48–50 scenarios each → **970 additional scenarios** (total **1,000**).
  - Target Ad Mix: **600 Viral Entertainment (60%)** · **250 Soft Brand Integration (25%)** · **150 Direct Promotion (15%)**.
  - Target Primary Languages: **550 EN** · **180 RU** · **80 TR** · **70 AR** · **60 FA** · **60 ZH**.
  - Every batch runs `video-factory:import` + `video-factory:audit` against the entire accumulated library to guarantee zero duplicates and ≥75 quality across all 1,000 scenarios.

---

## 6. CLI Commands

| Command | Purpose |
| :--- | :--- |
| `php artisan video-factory:seed-taxonomy` | Idempotently seeds categories, genres, audiences, languages, campaigns, and character bible. |
| `php artisan video-factory:import {path?}` | Imports one batch JSON file or all files in `database/data/video_factory/batches/`. |
| `php artisan video-factory:audit` | Re-runs compliance, semantic similarity, and 100-point quality scoring across all DB scenarios. |
| `php artisan video-factory:export --format=json|csv|txt|md|grok-prompts` | Exports filtered library subsets to `storage/app/video_factory/exports/`. |

---

## 7. Security, Rights & Content Governance

- Zero fake celebrity endorsements or deceptive deepfakes; parody archetypes are visibly stylized and flagged `synthetic_disclosure_required = true`.
- Only licensed/original music mood descriptors (no copyrighted track titles forced into prompts).
- No long in-frame text or brand logos requested inside Grok Imagine generation; typography/CTAs are applied in post-production.
- Zero fabricated VaultKey Digital discounts, prices, or guarantees.
- No automatic YouTube publishing without explicit admin approval (`vf_publications.approved_by` / `approved_at`).
