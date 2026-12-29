# Project rules (OT Server — site)

Server site (Laravel 13 + Blade + Tailwind v4 + pure JS, no React). Read `docs/guia-de-arquitetura.md` for the reason behind each rule.

## 1. Interface: ALWAYS use components
- Never hand-code an element that already has a component in `resources/views/components/`. Before creating new markup, search there.
- Buttons: `<x-button>` (variants `primary|secondary|success|danger`, sizes `sm|md|lg`, `href` becomes link, `icon`/`icon-right`, `disabled`, `block`, `as`). Forbidden `class="rt-btn ..."` directly in views.
- "Back to ...": `<x-back-link :href="...">`.
- Messages: `<x-alert type="success|error|warning|info">`; controller return with `->with('status')` → `<x-status />`. Validation error in a block: `<x-alert error="campo" />` (or `bag="member"` for named stash); disappear alone without error. Forbidden `@error('x')<x-alert ...>{{ $message }}</x-alert>@enderror`.
- Quick toast that disappears alone: `->with('toast', 'Texto')` or `->with('toast', ['message' => ..., 'type' => 'error'])` in the controller; `toast('Texto', { type })` in JS; `data-toast="Texto"` (+ `data-toast-type`) on a button. The `<x-toast.stack>` area is already in the layouts.
- Hover tip: `data-tooltip="Texto"` (the `title=""` also becomes the site tooltip; prefer `data-tooltip` in new code). Button with icon only: `aria-label` + `data-tooltip`.
- Inner boxes: `<x-card>` (`as`, `title`, `compact`); number with caption: `<x-stat label="...">`.
- Badges/labels (status, type, achievement): `<x-badge variant="neutral|success|danger|warning|info|gold|purple">` (`soft`, `pill`, `icon`); PvP type: `<x-world.pvp-badge :type>`. Forbidden `<span class="rounded bg-... text-[10px]">` hand-built.
- Tables: `<x-table>` (list with header) or `<x-table variant="info">` (label → value pairs); `scroll` for wide tables. Forbidden `<table class="...">` with custom style.
- Forms (label + field + error): `<x-field>` (input), `<x-textarea>`, `<x-form-select>` (`options` or `<option>` in the slot), `<x-checkbox>` (text in the slot, `hint`, `unchecked`), `<x-radio>` (checkbox pair: `name`, `value`, `checked`, `hint`); all accept `label`, `icon`, `hint` (prop or `<x-slot:hint>`), `mark="required|optional"`. Without `label`, only the field (label in a table cell). 2FA/Recovery Key code: `<x-code-input>`. Radio group: `<x-form.label>` + several `<x-radio>` + `<x-form.error name>`; option in card: `<x-form.choice>`. Never `<input type="checkbox|radio">` loose in views. Forbidden `@error(...)<p class="...">` assembled by hand.
- List filters: `<x-input>` and `<x-select>` (compact, no label). Numbered pagination: `<x-pagination :paginator="$x" label="..." />`.
- List search (GET): `<x-search-bar :action :value placeholder :keep>` (other filters in the slot, `name`, `button`, `active` to show "Clear"). Nothing of `<form role="search">` assembled by hand.
- Sorting column: `<x-table.sort column :sort :direction>` (`first="desc"` for numbers); the controller reads and validates `?sort=` and `?dir=`.
- Filters in use as removable tags: `<x-filter-chips :filters>` (list `['label' => ..., 'params' => [...]]` assembled in the controller or in `app/Support`).
- Loading: `<x-skeleton>` (`lines`, `variant text|box|avatar`); list that darkens while the filter loads: `data-loading-target="#lista"` in the `<form>` GET.
- Steps in a process (purchase, activate 2FA, order status): `<x-steps :steps :current label>` (each step text or `['label', 'hint', 'icon', 'state' => done|current|failed|pending]`).
- Password: `<x-field type="password">` already has the show/hide button; in new password, `strength` shows the strength meter.
- File upload: `<x-file-input name accept :max-kb>` (`max` for multiple, name with `[]`; `preview` for thumbnails). Never `<input type="file">` loose nor `<x-field type="file">`.
- Event history (punishments, changes): `<x-timeline>` + `<x-timeline.item title icon variant :date by>` (detail in slot).
- Initial/circle photo of someone: `<x-avatar :name>` (`src`, `size sm|md|lg`, `tone`).
- Page panel: `<x-panel title icon>`.
- Progress bar: `<x-progress :value :max>` (`variant primary|success|danger|warning|gold`, `size sm|md`, `label`). Forbidden `<span style="width: ...%">` hand-built.
- Tabs/filters in buttons on public site: `<x-tabs label :current :items>` (each item `label`, `href`, `icon`, `hint`, `count`; `tight` for A-Z); in dashboard, `<x-admin.tabs>`.
- "Click to see more": `<x-disclosure title summary>` (`open`). Nothing of `<details>` hand-styled on public site.
- Remaining time running alone: `<x-countdown :until>` (`ended="Expirado"`).
- Actions menu "⋯" (line with 3+ actions or dangerous action): `<x-dropdown label>` + `<x-dropdown.item>` (`href`, or `action` + `method` for form, `icon`, `danger`, accepts `data-confirm`).
- Empty list ("No ... found"): `<x-empty icon="...">Texto</x-empty>` (`compact`, `tone="success"`, slot `action` for a button); in team dashboard, `<x-admin.empty>`.
- Date: `<x-date :value="$x" />` (Carbon, game timestamp or text; `format="datetime|date|day|time|long|long-time|month|relative"`, `empty="—"`). Already sets server timezone, Portuguese and tooltip on hover. Forbidden `->format('d/m/Y ...')`, `diffForHumans()` or `Carbon::createFromTimestamp()` directly in view, except inside HTML attribute (then `->format()` anyway).
- Link to character: `<x-character.link :name="$name" />` (`external` opens in another tab). Never build `route('characters', ['name' => ...])` by hand.
- Line "Vocation · Level · World": `<x-character.summary :vocation :level :world>` (vocation by name or game number; only shows what is passed).
- Number: `<x-number :value="$x" />` (`decimals`, `compact` = "1.2 mi" with exact value in tooltip). Forbidden `number_format()` in view; inside attribute or PHP-built text, `App\Support\DisplayNumber::format($x)`.
- Game gold: `<x-gold :value="$x" />` (`compact`). Online/offline: `<x-online-dot :online>` (`label`, `show-offline`, `offline-tone="danger"`, `pulse`); nothing of ball `rounded-full bg-...` by hand.
- Copyable text (code, ID, command): `<x-copy :value="$x" />` (slot swaps what appears); common button that copies: `data-copy-text="..."`.
- Modal window: `<x-modal id title icon>` (`size sm|md|lg`, `tone info|question|success|warning|danger`, `:dismissible="false"`, `open`, slot `footer`); opens with `data-modal-open="#id"`, closes with `data-modal-close`. Forbidden `<dialog>` or overlay hand-built.
- Value in Coins: `<x-coin />` before the number (default = transferable; `:transferable="false"` for non-transferable coins; `:size="24"` highlighted). Do not use `<x-icon name="coins">` for balance/price.
- Icons: only `<x-icon name="...">` with Lucide names (https://lucide.dev/icons). Never paste `<svg>` into views. Brand logos that Lucide doesn't have: save the .svg in `resources/svg/brands/` and add the name to the `$brands` list of `components/icon.blade.php`.
- If the same markup snippet appears 2+ times, turn it into a component (anonymous in `components/`, or in a subfolder, e.g.: `components/account/…` → `<x-account.…>`). No partial `_algo.blade.php` with `@include`: domain components go in `components/<area>/` (`<x-news.article>`, `<x-shop.steps>`, `<x-guild-war.card>`…).
- Every new component: `@props([...])` on the first line WITHOUT comments inside (the Blade compiler breaks), `{{-- --}}` block with props and examples, `$attributes->merge()/->class()` on the root element, and an example in `resources/views/dev/ui.blade.php` (catalog in `/dev/ui`, local only).

## 2. CSS
- Colors only via tokens. Theme colors live in `@theme static` of `resources/css/app.css` and become Tailwind utilities: use `text-muted`, `border-line`, `bg-surface`, `bg-parchment`, `text-link`, `text-success`, `text-danger`, `text-coin`… in views (never `text-[var(--...)]` nor `[#hex]`). In CSS, `var(--color-...)`. New color = new token in `@theme`; do not create loose hex.
- Component styles go in `resources/css/components.css`, inside `@layer components`, with prefix `rt-`. Thus Tailwind utilities in `class` always win: do not use `!` (important).
- Page class (`tk-`, `chr-`, `bz-`…) only for what is truly unique to that page. New table, card, badge, and alert use the existing `rt-` component/style.
- After changing CSS or Tailwind classes: `npm run build`.

## 3. Blade / PHP
- Views without business logic: queries and calculations stay in the controller or in `app/Support`. No `\App\Http\Controllers\...` inside view; pass ready data.
- Never `window.confirm`/`alert`/`prompt` (native browser window). To confirm an action: `data-confirm="Question?"` on `<form>`, button or link (optional `data-confirm-title`, `data-confirm-button`, `data-confirm-variant`, and `data-confirm-type="Name"` to require typing name in actions without return), which opens global modal `<x-modal.dialogs>`; in JS, `await confirmDialog({ message })` / `alertDialog({ message })`.
- POST form already shows spinner on button and blocks double submission (JS). GET form that takes time: `data-loading`; to disable: `data-no-loading`.
- Without `onclick`/`onsubmit` inline: use `data-*` + `resources/js/app.js`. Already exist: `data-confirm="Question?"` (in `<form>`, button or link), `data-copy="#target"`, `data-href` (clickable line), `data-toggle-target`.
- Routes: names everywhere (`->name()`), `route('name')` in views (never fixed URL like `/shop`), controllers imported with `use`.
- Validation in Form Request when passing 3+ rules; authorization in Policy/Gate.
- Fixed texts in Brazilian Portuguese. Validation messages come from `lang/pt_BR/validation.php`; new field name in form → add in `attributes` there (e.g.: `'subject' => 'título'`).
- Files in UTF-8 with LF (see `.editorconfig`).

## 4. Before delivering
- `php artisan test --compact` must pass (feature tests cover the pages).
- `vendor/bin/pint --dirty` to format PHP (the CI runs `pint --test` on the whole project and fails if anything is out of standard).
- Changed interface? Open the page in the browser and check (including mobile width).

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
