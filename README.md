# WASPI REWARDS

A point/badge reward system built for the Waspito full-stack technical test. Users earn points and badges for commenting and liking, exposed through a token-gated JSON API, on Laravel 12 + Vue 3 + SCSS.

**Live demo:** https://waspi-rewards.onrender.com/ (deployed on Render via the included `Dockerfile` — see [Deployment](#deployment-render))

## Stack

- **Backend**: PHP / Laravel 12, Laravel Sanctum (API tokens)
- **Frontend**: Vue 3 (SPA, no router/state library — a plain reactive module handles auth state), hand-rolled `<Teleport>` modal (see [Assumption 5](#assumptions))
- **Styling**: hand-authored SCSS (`resources/sass/`), Tailwind CSS as a bonus utility layer
- **Database**: MySQL (dev), SQLite in-memory (tests)

## Setup

1. Install PHP dependencies:
   ```
   composer install
   ```
2. Copy `.env.example` to `.env` if you don't already have one, then set your database credentials. This project expects a MySQL database named `waspi_db`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=waspi_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Create the `waspi_db` database yourself (e.g. via phpMyAdmin or `mysql -u root -e "CREATE DATABASE waspi_db"`) — Laravel does not create MySQL databases automatically.
3. Generate an app key (skip if `.env` already has one):
   ```
   php artisan key:generate
   ```
4. Run migrations and seed the database:
   ```
   php artisan migrate:fresh --seed
   ```
   This prints the grading access token to the console (see below) and creates a set of demo users spanning every badge tier.
5. Install JS dependencies and build the frontend:
   ```
   npm install
   npm run build
   ```
   (or `npm run dev` for hot-reloading during development)
6. Serve the app:
   ```
   php artisan serve
   ```
   Visit `http://127.0.0.1:8000`.

## Using the app

The frontend has no password-based login — enter the email of any seeded user (see the table below) and you're signed in as that user, able to comment and like/unlike as them. Use the "New here? Create an account" link to register a brand-new user with just a name and email; they start at 0 points with no badge. The comment list has an "All" / "Mine" filter above it to switch between every comment and just your own.

| Email | Points | Badge |
|---|---|---|
| `ada@waspi.test` | 0 | none |
| `betty@waspi.test` | 50 | beginner-badge |
| `leo@waspi.test` | 500 | beginner-badge |
| `tessa@waspi.test` | 3000 | top-fan-badge |
| `priya@waspi.test` | 3050 | top-fan-badge |
| `sam@waspi.test` | 7550 | super-fan-badge |

## Grading access token

The `GET /api/users` endpoint requires an `access_token`, sent as either a query parameter or a bearer header. The seeder inserts a **fixed** token (not randomly generated), so it stays valid across every `migrate:fresh --seed`:

```
1|waspi-grader-2026-demo-token
```

Against the live deployment:

```
curl "https://waspi-rewards.onrender.com/api/users?access_token=1|waspi-grader-2026-demo-token"
```

or, running locally (see [Setup](#setup)):

```
curl "http://127.0.0.1:8000/api/users?access_token=1|waspi-grader-2026-demo-token"
```

or with the header instead of the query param:

```
curl -H "Authorization: Bearer 1|waspi-grader-2026-demo-token" https://waspi-rewards.onrender.com/api/users
```

A missing or wrong token returns `401` with an empty body.

## API reference

| Method | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/api/login` | — | Body: `{ "email": "..." }`. Returns a Sanctum token + user. |
| `POST` | `/api/register` | — | Body: `{ "name": "...", "email": "..." }`. Creates a new user (email must be unique) and returns a Sanctum token + user, same shape as login. |
| `POST` | `/api/logout` | Bearer token | Revokes the current token. |
| `GET` | `/api/users` | `access_token` | Lists all users. Optional filters: `type` (badge name), `points` (exact points). Includes `next_badge` per user. |
| `GET` | `/api/comments` | Bearer token | Lists all comments with like counts and per-user like/ownership flags. |
| `POST` | `/api/comments` | Bearer token | Body: `{ "body": "..." }`. Creates a comment as the authenticated user, awards points/badges. |
| `DELETE` | `/api/comments/{id}` | Bearer token | Soft-deletes a comment (author only). |
| `POST` | `/api/comments/{id}/like` | Bearer token | Likes a comment as the authenticated user, awards points/badges. |
| `DELETE` | `/api/comments/{id}/like` | Bearer token | Unlikes a comment. |

### Rate limiting

Every endpoint above is throttled to **60 requests per minute per token** — keyed by the Sanctum bearer token for authenticated routes, or the `access_token` for `/api/users`, so different tokens/users never share a budget. Exceeding it returns `429 Too Many Requests` with standard `X-RateLimit-*`/`Retry-After` headers. `/api/login` and `/api/register` (no token yet) fall back to per-IP limiting.

### Filtering example

```
curl "https://waspi-rewards.onrender.com/api/users?access_token=1|waspi-grader-2026-demo-token&type=top-fan-badge&points=3000"
```

## Points & badges

| Milestone | Points awarded | Badge |
|---|---|---|
| 1st comment ever | 50 | `beginner-badge` |
| 30th comment (cumulative) | 2500 | `top-fan-badge` |
| 50th comment (cumulative) | 5000 | `super-fan-badge` |
| 10th like (cumulative) | 500 | `beginner-badge` |

Points from comments and likes are additive into one running total. A user's badge is derived from where that total falls on a fixed point scale (see [Assumption 1](#assumptions)), not from which action produced the points — this is what lets `PointsService::currentBadge()` correctly classify a user sitting at, say, 3000 points as `top-fan-badge` regardless of how they got there. Points/badges are always recomputed from the user's live comment/like counts (see [Assumption 4](#assumptions)), so deleting a comment or unliking correctly claws back the points and drops the badge if it no longer qualifies. All the rules above are covered by tests in `tests/Unit/PointsServiceTest.php` and `tests/Feature/{CommentTest,LikeTest}.php`.

## Testing

```
php artisan test
```

Tests run against an in-memory SQLite database (configured in `phpunit.xml`), independent of the MySQL database used for local development.

## Assumptions

1. **Badge tiers are point thresholds, not action categories.** Thresholds are `1` / `2500` / `5000` points for beginner / top-fan / super-fan. These specific numbers were chosen so both the spec's literal per-action rule (first comment = 50 pts = beginner-badge) and its explicit example (a user with 3000 pts has top-fan-badge) hold at the same time — a naive 500/2500/5000 threshold set satisfies the 3000-pt example but fails the first-comment case, since 50 points falls below 500.
2. **A missing or invalid `access_token` returns `401` with an empty body**, rather than `200` with an empty array — the latter would be ambiguous with "the `points`/`type` filter simply matched nobody," which is a distinct, legitimate response the same endpoint must also support.
3. **No password-based authentication.** The spec only asks for actions to happen "as a user," so login is by email only: submitting a known email issues a Sanctum token for that user, used for all subsequent comment/like requests. New users can self-register with just a name and email (`POST /api/register`), signed in immediately the same way.
4. **Deleting a comment or unliking claws back its points and can downgrade the badge.** `comments_count`/`likes_count` on `users` are live tallies, and points/badge are always recomputed from those two counts (`PointsService::recalculate()`) rather than accumulated incrementally — so, for example, deleting a comment that had pushed a user past the 30-comment milestone drops them back to `beginner-badge` if their count falls back below it. This cascades to likers too: deleting a comment claws back the points/badge of everyone who liked it, since a comment is soft-deleted (its likes are never removed by the DB's cascade, which only fires on a hard delete) and a like on a no-longer-visible comment shouldn't keep counting toward a milestone.
5. **`vue-js-modal` (suggested in the brief) has no Vue 3 build**, so the add-comment modal is a small hand-rolled `Modal.vue` using Vue 3's built-in `<Teleport>` instead — no additional npm dependency was introduced.
6. **The fixed grading token is embedded client-side** in `resources/js/constants.js`, used by the `BadgeDisplay` component to call the graded `/api/users` endpoint directly from the UI (to demonstrate it working end-to-end). This is acceptable since it's the same token shared with the grader, and the app has no other secrets to protect.

## Deployment (Render)

**Deployed and live at https://waspi-rewards.onrender.com/**, running as a Render **Web Service** in Docker.

A multi-stage `Dockerfile` builds the frontend (`node:20-alpine`), installs PHP deps (`composer:2`), then assembles both into a `php:8.3-apache` runtime image. `docker/entrypoint.sh` runs on every container start/restart — it patches Apache to listen on Render's `$PORT`, caches config/routes/views (only possible at runtime, since real secrets aren't available at build time), runs `php artisan migrate --force`, then `php artisan db:seed --force`. Both are safe to repeat on every boot/redeploy: migrations are tracked and skipped if already applied, and `DatabaseSeeder` detects the existing grader user and skips entirely instead of duplicating the demo data — so the database seeds itself automatically, with no manual step.

To reproduce this deployment (or redeploy your own copy):
1. Push this repo to GitHub, then create a new Render **Web Service** from it with **Environment: Docker** (Render picks up the `Dockerfile` automatically).
2. Add a Render **MySQL** (or any reachable MySQL 8) instance, and set these environment variables on the web service:
   - `APP_KEY` — generate locally with `php artisan key:generate --show` and paste the output (`base64:...`).
   - `APP_URL` — your Render service URL (e.g. `https://waspi-rewards.onrender.com`).
   - `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` — from the MySQL instance.
   - `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync` (or `database`).
   - `APP_ENV`/`LOG_CHANNEL`/`PORT` are already set sensibly in the Dockerfile and don't need overriding.
3. Deploy. The first boot runs migrations and seeds the demo data automatically — check the deploy logs for the line `Grader access token: ...`.

This repository has not yet been pushed to a public GitHub repository as part of this submission — that's the one outstanding follow-up.
