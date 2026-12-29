# OT Server Website

Official website of a Tibia server based on **[Canary](https://github.com/opentibiabr/canary)**. It features news, accounts, characters, rankings, guilds, bazaar, store, and support, and also handles client login and account creation.

**Stack:** Laravel 13 (PHP 8.3) · Blade · Tailwind CSS v4 + Vite · Pure JavaScript · MySQL · PHPUnit · Laravel Boost

---

## Independent fork

This repository is the online source code backup for our independent Kinetix development. The default development branch is `website-main`, the local remote for this fork is `online-source-code-backup-website`, and the original project by [Lucas Giovanni](https://github.com/lucasgiovannibr/kinetix-aac) is available as `upstream`.

```sh
git clone --branch website-main --origin online-source-code-backup-website https://github.com/Galog33/kinetix-aac.git
cd kinetix-aac
git remote add upstream https://github.com/lucasgiovannibr/kinetix-aac.git
```

We develop locally and publish explicit source code checkpoints with `git push online-source-code-backup-website website-main`. Upstream updates are integrated deliberately. The existing `main` branch preserves a separate upstream snapshot.

## Features

| Area | What's Inside |
|---|---|
| **Public** | News and "Latest Updates", event calendar, server information, rates and stages, VIP, beginner's guide, client download, worlds, team, legal documents |
| **Community** | Character search, rankings (highscores), recent deaths, kill stats, bans, guilds and wars, polls, Char Bazaar |
| **Account** | Registration and login, password and Recovery Key recovery, two-factor authentication (app or email), active sessions, temporary password, connected accounts (Google, Discord, Twitch), badges, personal information, account deletion |
| **Characters** | Create, edit, hide, set as primary, schedule deletion |
| **Store** | Coins, VIP and subscriptions via Stripe, Game Codes, order history |
| **Support** | Tickets with categories, image attachments, and team responses |
| **Streamers** | Twitch Partner Program (Live Store) |
| **Game Client** | `POST /api/login` (or `/login.php`) and `POST /api/accountcreation`, compatible with client 13+ and OTClient |

---

## Requirements

- PHP **8.3+** with the extensions `pdo_mysql`, `mbstring`, `openssl`, `gd`
- Composer 2
- Node.js 20+ and npm
- MySQL 8 (or MariaDB): the **same database as Canary**
- Optional: Docker, to spin up MySQL with `docker compose`

## Installation

```bash
# 1. Dependencies
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate
# edit the .env: database, server name, game IP/port (see table below)

# 3. Database (optional: local MySQL via Docker)
docker compose up -d
php artisan migrate

# 4. Front-end
npm run build
```

`php artisan migrate` is safe on a database that already has `schema.sql` from Canary: existing game tables are ignored (see `app/Support/CanaryMigration.php`).

## Running in development

```bash
composer run dev          # PHP server + Vite (hot reload) + queue
# or separate:
php artisan serve         # http://127.0.0.1:8000
npm run dev
php artisan schedule:work # scheduled tasks (store credits and deletions)
```

In production, configure the Laravel cron to run `php artisan schedule:run` every minute and run `php artisan optimize` on deploy (includes icon caching).

## Configuration (.env)

Server values are in `config/ot.php` and are read from `.env`. The main ones:

| Variable | Purpose |
|---|---|
| `DB_*` | Website database (can be the same as Canary) |
| `CANARY_DB_*` | Game database (accounts, players, guilds...) |
| `OT_NAME` | Server name displayed on the website |
| `OT_WORLD_NAME`, `OT_GAME_HOST`, `OT_GAME_PORT`, `OT_WORLD_LOCATION` | World sent to the client on login |
| `OT_AUTH_TYPE` | `session` or `password`: must be equal to the `authType` of the `config.lua` |
| `OT_CANARY_CONFIG` | Path to the Canary's `config.lua` (PvP type, rates) |
| `OT_STAGES_LUA`, `OT_EVENTS_JSON` | Canary experience stages and events calendar |
| `OT_CLIENT_VERSION`, `OT_CLIENT_DOWNLOAD_URL` | Client version and download link |
| `OT_DISCORD_URL`, `OT_INSTAGRAM_URL`, `OT_WIKI_URL` | Social media links |
| `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` | Store payments (webhook at `POST /stripe/webhook`) |
| `GOOGLE_*`, `DISCORD_*`, `TWITCH_*` | Social login (callback at `/connections/{provider}/callback`) |

Never send the `.env` to Git.

## Server commands

| Command | What it does |
|---|---|
| `php artisan ot:poll "Title" "Option A" "Option B" --days=7` | Creates a poll |
| `php artisan ot:game-code --days=30 --coins=0 --count=10` | Generates Game Codes |
| `php artisan ot:twitch-partner [channel] [--reject]` | List, approve or reject streamers |
| `php artisan hints:import [file]` | Import homepage tips |
| `php artisan ot:shop-credit` | Credit paid orders (runs automatically via scheduler) |
| `php artisan ot:delete-characters` | Execute scheduled exclusions (runs automatically via scheduler) |

## Structure

```
app/
  Console/Commands/   ot:* commands listed above
  Http/Controllers/   website and client API controllers (Api/)
  Models/             website models; Models/Canary/ = game tables
  Support/            business logic (Shop, Bazaar, Highscores, TwoFactor…)
resources/
  views/components/   reusable Blade components (x-button, x-card…)
  views/              pages grouped by area
  css/                app.css (tokens and pages), components.css, rubinot.css (layout)
  js/app.js           page behavior (no framework)
routes/web.php        website · routes/api.php: game client
tests/Feature/        tests for each page and workflow
docs/                 architecture and best practices guide
```

## Interface: components

The entire interface is built with Blade components in `resources/views/components/`. Do not write buttons, cards, or alerts "by hand":

```blade
<x-panel title="My Account" icon="user">
    <x-alert type="warning" icon="file-warning" title="Warning">This action is permanent.</x-alert>

    <x-card class="mt-3">
        <x-button :href="route('account.manage')" icon="settings">Manage Account</x-button>
        <x-button variant="danger" size="sm">Delete</x-button>
    </x-card>
</x-panel>
```

| Component | Usage |
|---|---|
| `x-panel` | Page panel with header |
| `x-button` | Button or link: `variant` (primary, secondary, success, danger), `size` (sm, md, lg), `icon`, `disabled` |
| `x-back-link` | "Back to …" button |
| `x-card`, `x-stat` | Inner box; number with caption |
| `x-alert`, `x-status` | Messages: success, error, warning, info |
| `x-field`, `x-textarea`, `x-form-select`, `x-checkbox` | Form fields with label, hint and error (`mark="required|optional"`) |
| `x-code-input` | 2FA / Recovery Key code box |
| `x-input`, `x-select` | Compact list filter fields |
| `x-badge` | Short badge (status, type, achievement): 7 colors, `soft`, `pill`, `icon` |
| `x-table` | Table: list with header or `variant="info"` (label → value) |
| `x-coin` | Server Coin Icon (default: transferable; `:transferable="false"` for non-transferable; `size` in multiples of 12) |
| `x-pagination` | Numbered Pagination |
| `x-news.article`, `x-shop.steps`, `x-shop.not-configured`, `x-guild.logo`, `x-guild.in-game`, `x-guild-war.card`, `x-guild-war.fees`, `x-ticket.status`, `x-account.profile-form` | Domain Components (previously partials `_*.blade.php`) |
| `x-icon` | [Lucide](https://lucide.dev/icons) icons via Blade Icons (`<x-icon name="crown" />`); brand logos in `resources/svg/brands` |

With `APP_ENV=local`, the catalog of all components is located in **`/dev/ui`**.

## Quality

```bash
php artisan test --compact   # tests (must pass before every commit)
vendor/bin/pint --dirty      # PHP formatting
npm run build                # builds CSS/JS
```

## For contributors (people and AI)

- Project Rules: [`CLAUDE.md`](CLAUDE.md) / [`AGENTS.md`](AGENTS.md)
- Architecture, decisions, and next steps: [`docs/guia-de-arquitetura.md`](docs/guia-de-arquitetura.md)
- The **Laravel Boost** is installed: AI agents (Claude Code, etc.) use the MCP server from `.mcp.json` and skills from `.claude/skills/`. After updating packages, run `php artisan boost:update`.

## Notice

The visual layout was inspired by another server, and the current logo and background images are provisional. Replace them with the server's own identity before publishing.

Tibia is a trademark of CipSoft GmbH. This project is not affiliated with CipSoft.
