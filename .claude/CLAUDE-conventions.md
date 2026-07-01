# Monkey Island — Shared Project Conventions

> Reference doc for all subagents in `.claude/agents/`. Keep this the single source of
> truth for stack facts, commands, and domain vocabulary so every agent stays consistent.

## What this app is

A **Laravel 12 quiz game** with a **gacha card-collection** system. Players answer
timed multiple-choice questions across subjects, earn scores, appear on leaderboards,
and draw collectible cards. User-facing copy is in **Thai** — match existing tone/language
when adding UI text or flash messages.

## Tech stack (authoritative)

- **Backend:** Laravel 12, PHP 8.2, PSR-4 `App\` → `app/`.
- **Key packages:** `livewire/livewire ^3.6`, `maatwebsite/excel ^3.1`,
  `spatie/laravel-permission ^6.21`, Laravel Breeze (admin auth).
- **Frontend:** Blade + Alpine.js 3 + Tailwind CSS 3 + DaisyUI 5 + AdminLTE 4, built with
  Vite. **No Vue, React, or TypeScript.** Keep interactivity in Alpine.
- **Testing:** **PHPUnit 11** (NOT Pest). SQLite `:memory:`, `RefreshDatabase`. See
  [phpunit.xml](../../phpunit.xml).
- **Formatting:** **Laravel Pint** with defaults (no `pint.json`). No PHPStan/Larastan.
- **Infra defaults:** SQLite (dev, can switch to MySQL), database cache/queue/session,
  broadcasting disabled (no WebSockets/Reverb/Pusher).

## Commands

| Task | Command |
|------|---------|
| Run app (server + queue + logs + vite) | `composer dev` |
| Run tests | `php artisan test` |
| Format code | `vendor/bin/pint` (or `vendor/bin/pint --dirty`) |
| Build frontend | `npm run build` / `npm run dev` |
| Migrate | `php artisan migrate` |

## Domain glossary

- **Player** — identified by a unique 10-digit `player_code` in a 30-day cookie (no login).
  `App\Models\Player`, `Player::generatePlayerCode()`.
- **Game modes** — `single` (10q/30s), `mixed` (20q/25s), `fun` (15q/60s),
  `ranking` (25q/20s, mixed subjects). Logic in `App\Http\Controllers\GameController`.
- **Helpers (lifelines)** — 4 per game: `fifty_fifty`, `ask_audience`, `extra_time`,
  `skip`. Stored as JSON on `game_sessions`.
- **Scoring** — 1 point per correct answer; ranked by `score DESC, time_taken ASC`.
- **Gacha** — weighted RNG in `Card::gachaDraw()`; rarities/weights: common 60, rare 25,
  epic 12, legendary 3 (see `Card::$rarityConfig`). No pity system currently.
- **Collection** — `player_cards` pivot with `quantity` + `first_obtained_at`.
- **Leaderboard** — `Leaderboard::updateRanks()` uses DB-specific SQL (MySQL user vars vs
  SQLite/PostgreSQL CASE). Cached via `CacheService`.
- **CacheService** (`App\Services\CacheService`) — subjects 1h, leaderboards 5m. Always
  call the matching `clear*Cache()` after mutating subjects/questions/leaderboards.

## Conventions

- Prefer **thin controllers**; extract reusable logic into `app/Services/`.
- Respect existing cache invalidation — mutating subjects/questions/leaderboards must
  clear the relevant `CacheService` keys.
- Admin routes must stay behind `auth` + `verified` middleware.
- `/clear-player` in [routes/web.php](../../routes/web.php) is a debug route marked
  "remove in production" — don't rely on it; flag it in reviews.
- Always run `vendor/bin/pint` and `php artisan test` before considering a change done.
