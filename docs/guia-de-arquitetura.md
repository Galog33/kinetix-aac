# Architecture guide and best practices — OT Server site

Project analysis as of 09/12/2026 and the standard it must follow from now on.
The short rules (the "what") are in `CLAUDE.md` / `AGENTS.md`; this document explains the "why" and the plan.

---

## 1. Where the project stands today

**Stack:** Laravel 13 (PHP 8.3) · Blade · Tailwind CSS v4 via Vite · Pure JS · MySQL (site) + Canary game database · PHPUnit (94 feature tests).

### Strengths
- **Feature tests covering the pages** (94 tests, 922 assertions). This is what allowed migrating 130 buttons safely: any broken view appears as a 500 error in the test.
- **Logic outside of views for the most part:** `app/Support/*` (Bazaar, Shop, Highscores, TwoFactor…) concentrates business logic in testable classes.
- **Color tokens** already existed in `:root` (`--btn-primary-*`, `--box-*`), which facilitates theming and consistency.
- Some components already existed (`x-panel`, `x-icon`, `x-field`, `x-status`).

### Problems found
| # | Problem | Impact |
|---|----------|---------|
| 1 | **Hand-written buttons** in 127 places, with 5 variations (`rt-btn`, `-secondary`, `-success`, `-danger`, `-sm`) + `pager-btn` duplicating the same visual | Any visual adjustment required editing dozens of files; easy to forget one |
| 2 | **CSS outside of layer (`@layer`)**: site classes overrode Tailwind utilities. Therefore `!py-2`, `!p-2`, `!w-auto`, and `class="rt-btn py-2"` simply **did nothing** (9 "large" buttons were equal to normal ones) | Silent visual bugs and use of `!important` |
| 3 | **22 CSS prefixes per page** (`tk-`, `chr-`, `si-`, `dl-`, `vp-`, `mng-`…) and **8 different table styles** (resolved: now it's all `<x-table>`) | Inconsistent visual between pages; CSS grows with each new page |
| 4 | **95 loose hex colors** in `app.css`, outside of tokens | Changing the palette/brand becomes a treasure hunt |
| 5 | Forms: `x-field` exists, but only 9 files use it; several label + input + `@error` hand-written blocks | Error message and accessibility inconsistent |
| 6 | View accessing backend classes (`\App\Http\Controllers\TicketController::SORTS`, `\App\Models\Ticket::CATEGORIES`) | Coupling: the view knows the controller |
| 7 | `onclick=` / `onsubmit=` inline in 8 places | Mixes behavior with markup; hinders CSP |
| 8 | Full class name routes (`\App\Http\Controllers\...`) instead of `use`; some fixed links (`href="/vip"`, `href="/shop"`) | Reading and renaming routes is harder |
| 9 | **The project is not in Git** | No history, no undo, no review. It's risk #1 |
| 10 | Logo, background, and visual name copied from RubinOT | Legal risk before publishing: needs own branding |
| 11 | Laravel Boost not installed (the `CLAUDE.md` requires it) | AI agents work without official Laravel guidelines for this project |

---

## 2. What was done now

### New components (`resources/views/components/`)
| Component | Replaces | Usage |
|---|---|---|
| `<x-button>` | `rt-btn*`, `pager-btn` (130 uses) | `<x-button variant="danger" size="sm" icon="file-warning">Excluir</x-button>` |
| `<x-back-link>` | 13 "Back to …" buttons | `<x-back-link :href="route('account')" class="mb-3">Back to Account</x-back-link>` |
| `<x-alert>` | `rt-alert-*`, `dl-warning`, `pi-note` | `<x-alert type="warning" icon="file-warning" title="Warning">…</x-alert>` |
| `<x-card>` | `<div class="rt-card">` (40 uses) | `<x-card as="form" method="GET" compact>…</x-card>` |
| `<x-stat>` | "number + caption" cards | `<x-stat label="Membros">{{ $n }}</x-stat>` |
| `<x-select>` | `<select class="hs-select">` (24 uses) | `<x-select name="status" :options="$opts" placeholder="Todos" />` |
| `<x-pagination>` | `@include('partials.pager')` | `<x-pagination :paginator="$guilds" label="guildas" />` |
| `<x-icon>` (rewritten) | 50 hand-drawn SVGs + 4 `<svg>` loose in views | Lucide via Blade Icons: 2,400+ icons by name, logos in `resources/svg/brands` |
| `<x-badge>` | 5 seal styles (`tk-status`, `wd-pvp`, `lg-badge`, `bd-chip`, `sh-bonus`) + 2 built with loose Tailwind | `<x-badge variant="success">` · `soft` · `pill` · `<x-world.pvp-badge>` |
| `<x-textarea>`, `<x-form-select>`, `<x-checkbox>`, `<x-form.label>`, `<x-form.error>` | 23 blocks `label` + field + `@error(...)<p class=...>` built by hand | `<x-textarea name="body" label="Mensagem" mark="required" hint="..." />` |
| `<x-input>`, `<x-code-input>` | `<input class="rt-control">` in filters; `tf-box !w-40` repeated in 2FA | `<x-input name="search" :value="$s" />` · `<x-code-input autofocus />` |
| Domain components | 7 partials `_*.blade.php` with `@include` | `<x-news.article>`, `<x-shop.steps :step="2">`, `<x-guild-war.card>`, `<x-ticket.status>`… |
| `<x-table>` | 8 table styles (`rt-table`, `chr-table`, `chr-list`, `si-table`, `dl-table`, `vp-table`, `mng-info` and loose Tailwind tables): 42 tables | `<x-table scroll>` (list) · `<x-table variant="info">` (label → value) |

Old components adjusted: `x-status` now uses `x-alert`; `x-field` uses classes `rt-hint` / `rt-error`.

### CSS
- New `resources/css/components.css` with all component styles **inside `@layer components`**. Result: `class="py-2"`, `w-full`, `mb-3` passed to a component work, without `!`.
- Button rewritten with **variables per variant**: one drawing rule only, each variant swaps 10 variables. Adding a new variant = 1 block of variables.
- Visible focus on keyboard (`:focus-visible`) on all buttons; disabled link uses `aria-disabled` and is not clickable.
- `hs-select` turned into `rt-control` (the compact filter control, also used in filter inputs).

### Tools
- **Live catalog in `/dev/ui`** (only with `APP_ENV=local`): shows all variants side by side. Every new component gets an example there.
- **Project rules** at the top of `CLAUDE.md` and `AGENTS.md` (outside the Boost block, so they aren't deleted when Boost is installed).

The 94 tests continue to pass.

---

## 3. The standard to follow (best practices research)

### 3.1 Blade components — as Laravel recommends
1. **Anonymous component** (only the file `.blade.php`) for UI. Component with PHP class (`php artisan make:component`) only when logic/dependency injection is needed.
2. **`@props` on the first line**, with default values. Anything that doesn't fit props falls into `$attributes` and should go to the root element with `$attributes->merge([...])` or `$attributes->class([...])`. This way users can pass extra `id`, `wire:`, `data-*`, `aria-*`, `class` without the component needing to predict them.
3. **Small and enumerated props** (`variant`, `size`) instead of loose booleans (`primary`, `big`, `red`). This is what Breeze/Jetstream, Flux, and shadcn do.
4. **Named slots** for regions (`<x-slot:actions>` in `x-panel`) instead of passing HTML in prop.
5. **Folder organization** when growing: `components/ui/*` (generics: button, card, alert) and `components/<domain>/*` (e.g., `components/guild/war-card.blade.php` → `<x-guild.war-card>`). Partials with `_` (`guild-wars/_card`, `news/_article`, `shop/_steps`) are natural candidates.
6. **Known caveat:** don't put comments `//` inside `@props([...])` — the Blade compiler gets lost with `<x-…>` and parentheses there (that was today's 500 error). Document in the `{{-- --}}` block.

### 3.2 Layered design system
```
Tokens (colors, fonts, spacing)   → :root in app.css
  └─ Base components (rt-*)        → components.css (@layer components) + components/*.blade.php
       └─ Domain components       → components/<domain>/*.blade.php (use the base components)
            └─ Pages              → views/* only compose components + layout utilities
```
Golden rule: **page does not define color or control styling**; only layout (grid, gap, margin) with Tailwind utilities.

### 3.3 Tailwind v4
- Theme in CSS with `@theme` (already used). Site color tokens can migrate to `@theme` (`--color-primary` etc.) to become utilities (`bg-primary`, `text-danger`) and end `text-[var(--color-danger)]` repetition in dozens of views.
- Custom styles in `@layer components`; never loose.
- `@source` to ensure classes used only in PHP are found (already exists for framework pagination).

### 3.4 Accessibility (WCAG 2.1 AA)
- Action button = `<button>`; navigation = `<a>`. The `x-button` decides based on the presence of `href`.
- Visible focus, contrast ≥ 4.5:1 on text, `aria-disabled` on disabled link, `role="alert"` on error (already in `x-alert`).
- Every input with `<label for>` — the `x-field` ensures this; hence using it on all forms.

### 3.5 Backend
- **Slim Controller:** validates (Form Request), calls `app/Support` or an Action, returns view with ready data.
- **Form Requests** for validation and **Policies** for "can do this?" (guild leader, character owner...).
- **Routes** grouped by controller (`Route::controller(GuildController::class)->group(...)`), with `use` at the top and `->name()` everywhere.
- **Config/env:** nothing with `env()` outside `config/*.php` (breaks with `config:cache`).
- **Security:** throttle on sensitive routes (already exists), CSRF (default), never trust game client input.

### 3.6 Quality and process
- **Git immediately** (`git init`, `.gitignore` already exists) + small commits. Without this, none of the other practices protect the project.
- **Pint** (`vendor/bin/pint`) to format PHP; run before each commit.
- **Tests:** keep the habit; add component tests with `$this->blade('<x-button href="/x">Ok</x-button>')->assertSee('href="/x"', false)`.
- **CI** (GitHub Actions): `composer install` → `pint --test` → `php artisan test` → `npm run build` on every push.
- **Laravel Boost** (`composer require laravel/boost --dev` + `php artisan boost:install`): gives AI agents official guidelines for the exact Laravel/Tailwind version and tools to read logs, routes, and the database.

---

## 4. Recommended plan (in order)

| Priority | Task | Effort |
|---|---|---|
| 🔴 Now | Put the project in Git | 10 min |
| 🔴 Now | Install Laravel Boost | 5 min |
| 🔴 Before publishing | Swap logo, background, and visual name of RubinOT for own brand | variable |
| ✅ Implemented | `x-field` on all forms + `<x-textarea>`, `<x-checkbox>`, `<x-form-select>`, `<x-input>`, `<x-code-input>` | — |
| ✅ Implemented | Theme colors in `@theme static` (utilities `text-muted`, `border-line`…); 0 hex and 0 `[var(--…)]` color in views; 0 `!` | — |
| ✅ Implemented | Partials `_*.blade.php` became domain components | — |
| ✅ Implemented | `onclick`/`onsubmit` inline → `data-confirm`, `data-copy`, `data-href` + `app.js` | — |
| ✅ Implemented | Controllers imported with `use`, all 117 routes with name, views only with `route()` | — |
| ✅ Implemented | CI in GitHub Actions: Pint + build + tests + `composer audit` | — |
| ✅ Implemented | Validation messages in Portuguese (`lang/pt_BR`) | — |
| 🟡 After | remaining Hex in page classes of `app.css` (unique decorative colors) and in the `rubinot.css` ported | average |
| 🟡 After | Classes `\App\Support\...` called directly in views (e.g.: `Shop::money`) → ready helpers/data from the controller | small |
