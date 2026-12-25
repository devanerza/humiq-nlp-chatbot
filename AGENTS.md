# AGENTS.md — Humiq

## Project state

- Repo is at **design stage**: only `PRD.md`, `TASK.md`, `CHECKLIST.md`, `README.md`, `AGENTS.md` exist. No app code, no Git repo yet.
- `PRD.md` is the spec; `TASK.md` is the phase plan and completion checklist; `CHECKLIST.md` is security/dependency/deployment verification; `README.md` is the public overview. Keep them in sync with code.
- Docs/UI are in Indonesian; code identifiers follow PRD names (`NlpService`, `preprocess()`, `normalizeWords()`, `analyzeSentiment()`, `ChatbotService::reply()`, etc.).
- Open PRD decisions (`[Usulan]`, section 19, IDs `U-01`..`U-15`) must be settled/recorded before coding, not silently chosen.

## Required Git convention

- **Every change must be committed using Conventional Commits**: `<type>(<scope>): <summary>` (e.g. `feat(nlp): add Jaccard engine`, `docs: update deployment checklist`).
- Types: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `style`, `perf`, `build`, `ci`. Scopes: `nlp`, `api`, `chatbot`, `dashboard`, `db`, `docs`, `deps`.
- One logical change per commit; stage only intended files. Never commit DB credentials or logs.
- If Git is not initialized yet, initialize before making changes.

## Planned stack and layout (from PRD)

- PHP 8+ OOP, MySQL InnoDB utf8mb4 via PDO, HTML + Tailwind CSS, vanilla JS Fetch API, inline SVG, Laragon/XAMPP.
- No LLM, no ML model, no chart library, no frontend framework. Prefer stdlib/native; avoid new dependencies unless justified.
- Entry files: `index.php` (employee chat), `dashboard.php` (HR analytics), `api/chat.php` (single endpoint). Business logic in `classes/`, DB in `config/database.php` + `classes/DatabaseManager.php`, data files in `data/`, DDL in `database.sql`, seeder in `seed_hr.php`.

## Architecture invariants

- UI communicates only with `api/chat.php`; no direct DB access from views.
- All NLP logic stays in PHP classes; all DB access goes through `DatabaseManager` using PDO prepared statements with `ATTR_EMULATE_PREPARES = false`.
- Client chat bubbles use `textContent`; dashboard dynamic output uses `htmlspecialchars($s, ENT_QUOTES, 'UTF-8')`.
- `api/chat.php` contract: only POST (405), trimmed `mb_strlen(..., 'UTF-8')` 1–500 (400), success 200 JSON (`jawaban`, `topik`, `confidence`, `sentimen`, `is_fallback`, `saran_topik`), Throwable → `error_log()` + 503 friendly JSON. Rejected 400/405 requests must not create log rows.
- Fallback rule: threshold `0.30` (calibratable 0.25–0.35); best score `< 0.30` → fallback with `intent_id = NULL`; second-topic suggestion only if non-fallback and score `>= 0.30`; tie-break smallest intent `id`.
- Sentiment runs on `normalizeWords()` output **before** stopword removal; handle negators (2-token window) and the bigram `belum cair`.
- `pola_bersih` is precomputed once during seeding via `NlpService::preprocess()`; runtime must not preprocess all corpus patterns.
- Build order matters: `seed_hr.php` depends on `NlpService::preprocess()`, so finish `JaccardEngine`, `LightweightStemmer`, and `NlpService` before running the seeder.
- `dashboard.php` has **no authentication by design**; keep prototype local-only, never expose publicly.
- Corpus is fixed at 8 intents × 7 patterns = 56 patterns; maintain existing intent codes and `nama_topik` from PRD 10.1.

## Verification

- No test/build commands exist yet. When implementing, add a small assert-based self-check (TASK P2.7) instead of a test framework.
- Target checks from PRD/TASK: B1 preprocessing → `cek jadwal gaji kapan cair`; Jaccard examples `0.6000` and `0.1429`; sentiment examples `-2`, `-1`, `+1`; 30 black-box scenarios A–D; KPI values must match direct SQL counts.
- Before marking a task done, tick its checkbox in `TASK.md` and verify relevant items in `CHECKLIST.md`.
