# WikiOasis Wrapped

Your year on WikiOasis, wrapped. A short, tappable story of everything a user did across the farm this year, built from the [Figma design](https://www.figma.com/design/20svnVujPmIKGmMk3BvPud/WikiOasis-Wrapped).

**Stack:** Laravel 13 + Inertia + Vue 3 (an SPA, with Laravel handling routing, OAuth and data). Plain scoped CSS, Hanken Grotesk self-hosted at build time.

## How it fits together

```
 every wiki                          central DB (db-other-us-east-011)        Laravel app
┌──────────────────────────┐        ┌──────────────────────────┐        ┌──────────────────────┐
│ GenerateWrappedData.php  │  .sql  │ wiki_user_stats          │  read  │ WrappedBuilder turns │
│ (WikiOasisMagic)         │ ─────► │ global_user_stats        │ ─────► │ rows into the story  │
└──────────────────────────┘ import └──────────────────────────┘        └──────────────────────┘
```

1. **Export.** `mediawiki/maintenance/GenerateWrappedData.php` runs once per wiki and writes a `.sql` file of precomputed per-user stats for the year. Run it once more on the central wiki with `--global` for global groups, locks and blocks.
2. **Import.** Load the files into the `wrapped` database on db-other-us-east-011.
3. **Serve.** Users sign in with WikiOasis OAuth. The app looks up their rows by central id, builds the story and caches it.

Nothing is computed against the wikis at request time, so the app never touches production wiki databases.

## The export script

Lives here for review. It's meant to move into `WikiOasisMagic/maintenance/` (namespace `WikiOasis\WikiOasisMagic\Maintenance`, adjust if yours differs).

```bash
# Per wiki
php run.php WikiOasisMagic:GenerateWrappedData --wiki=examplewiki --year=2026 --output=/srv/wrapped/2026/examplewiki.sql

# Once, on the central wiki
php run.php WikiOasisMagic:GenerateWrappedData --wiki=metawiki --year=2026 --global --output=/srv/wrapped/2026/_global.sql
```

Each file deletes that wiki's rows for the year before inserting, so re-running and re-importing is safe. All reads go to replicas.

What it collects per user per wiki: edits, pages created, uploads, reverts made (`mw-rollback`/`mw-undo`/`mw-manual-revert` tags), edits of theirs that were reverted (`mw-reverted`), bytes added, biggest single edit, monthly counts, a 7×24 hour-of-week grid (UTC), a bitmap of active days (for streaks across wikis), patrols/blocks/deletes/protects, admin status, pages they started that now have 5+ other editors, uploads used on 3+ pages, whether they're the wiki's top contributor, and their timezone preference. Bots are skipped.

## Importing

```bash
php artisan migrate
php artisan wrapped:import /srv/wrapped/2026/*.sql
```

`wrapped:import` uses the app's DB credentials and clears cached stories afterwards. Plain `mysql wrapped < file.sql` works too (run `php artisan cache:clear` after).

## Local development

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
```

For a quick look without MariaDB or OAuth, point `.env` at SQLite and switch on the demo:

```dotenv
DB_CONNECTION=sqlite
WRAPPED_DEMO=true
```

```bash
touch database/database.sqlite && php artisan migrate --seed
npm run build && php artisan serve
```

- `/` is the landing page
- `/demo` plays the story with the Figma mock-up data (no login needed)
- `/demo?as=editor` is the same without the admin and global slides

`php artisan db:seed` loads the same mock-up user ("Zippybonzo", central id 1) into the real tables, so `/wrapped` can be tested end-to-end too.

## OAuth

Register an OAuth 2.0 consumer on the central wiki (`Special:OAuthConsumerRegistration/propose/oauth2`): confidential client, "User identity verification only", callback `{APP_URL}/auth/callback`. Put the client id and secret in `.env`. Only the user's central id and username are kept, in the session.

## Production

Lives at https://wrapped.wikioasis.org on apps-us-east-021, set up the same way as TSPortal. **The full runbook (first deploy, loading data, yearly rollover) is in [docs/DEPLOYING.md](docs/DEPLOYING.md).**

- **WikiOasis/salt** owns the box: `salt/wrapped` (the `.env`, storage dirs, `/srv/wrapped-import`), the vhost `salt/nginx/files/wrapped.conf.jinja`, the haproxy route, and `mariadb.wrapped_db`. That state creates the `wrapped` schema on db-other-us-east-011 and grants it to TSPortal's DB user, which this app signs in as. Settings are in `pillar/wrapped`. The secrets (`wrapped:app_key`, `wrapped:oauth_client_id`, `wrapped:oauth_client_secret`) go in `pillar/private`.
- **WikiOasis/slop-conf** owns the code: the `wrapped` project builds on staging (composer, npm, Vite) and syncs to `/srv/wrapped`. It runs migrations, clears the story cache and runs `artisan optimize`.

```bash
slop deploy -p wrapped
```

Each year: copy the export's `.sql` files into `/srv/wrapped-import/<year>/` on the apps box, then run:

```bash
sudo -u www-data php /srv/wrapped/artisan wrapped:import /srv/wrapped-import/<year>/*.sql
```

To roll the site over to the new year, bump `wrapped:year` in pillar.

## Where things live

| Path | What |
| --- | --- |
| `app/Wrapped/WrappedBuilder.php` | Turns rows into slide data, including all the copy that depends on numbers. Pure, well tested. |
| `app/Wrapped/StatsRepository.php` | Reads the central DB, percentile ranking, caching |
| `app/Wrapped/DemoData.php` | Mock-up fixture matching the Figma frames |
| `resources/js/pages/Story.vue` | The player: progress bar, tap/hold/keys, auto-advance, phone vs desktop framing |
| `resources/js/components/slides/` | One component per slide |
| `resources/js/shareCard.js` | Draws the share card to a PNG in the browser |

### Story controls

Tap right/left to move, hold to pause, or use ← → and Space. On desktop the story sits in a phone-sized frame with arrow buttons either side. The admin slide only shows for sysops and the global slide only for people with a global group.

## Tests

```bash
php artisan test
```
