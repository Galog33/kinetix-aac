# Char Bazaar: complete analysis for implementation

Analysis Date: 09/12/2026. References used:

- the saved RubinOT page (`TibiaWiki/Rubinot/Bazaar - RubinOT.html`, "Current Auctions" list, and its JS bundles: endpoints, fields, texts, and validations);
- the official Tibia FAQ, topic *Character Auctions* (entries 132, 191–203, and 220);
- **our own server** (`meu-server/canary/canary-main/src/game/character_auction/*`, `config.lua`, migration `63.lua`). It is the authority: the site must follow the same database contract.

---

## 1. Where we are and what remains

| Part | Who does | Status |
|---|---|---|
| Create the auction (conditions, starting price, end date, highlights) | Client 15.40 → Server (package 0x76) | **Ready on Server** |
| Start, end, collect, pay the seller, transfer the character, cancel | Server Cycle (`processAuctions`), on startup and server save | **Ready on Server** |
| Cancel auction without bid | Server (`/auction cancel <id>`, GM only) | Ready on server and site (auction page and My Auctions; `App\Support\BazaarCancellation`) |
| List auctions, history, my auctions, my bids, favorites | Site | **Ready (simple version)** in `BazaarController` + `app/Support/Bazaar.php` |
| **Place bid** | Site (on the official Tibia, bids only exist on the site) | **Remaining. No one records in `character_auction_bids` today.** |
| Auction details page (tabs) | Site | **Remaining** |
| "Summary" modal in the list | Site | **Remaining** |
| Paying an auction "awaiting payment" | Site/cycle | The cycle already attempts again on each server save; remaining to show this on the site |

Conclusion: the server is complete; the site's work is **bid**, **details**, **summary**, **cancel/abort**, and the **visual** of the list. The current list text ("Bids are given in-game") is incorrect and must be removed when the bid exists.

---

## 2. Char Bazaar Rules

### 2.1 Server Configuration (`config.lua`)

| Key | Value | Usage |
|---|---|---|
| `characterAuctionFee` | 50 | Seller fee, in **transferable** coins, reserved when creating |
| `characterAuctionCommissionPercent` | 12 | Commission on the final price, rounded down (in favor of the seller) |
| `characterAuctionMinBid` | 57 | Minimum initial price accepted |
| `characterAuctionMinDays` / `MaxDays` | 1 / 28 | Allowed duration (fansites cite 2–28 on official; adjustable) |
| `characterAuctionMinLevel` | 8 | Minimum level to auction |
| `PaymentDays` (code) | 7 | Time for winner to pay |
| `MaximumItems` / `MaximumHighlights` (code) | 4 / 5 | Featured items / sales arguments (store items count as argument) |

The site must read these values from one place only (suggestion: `config/ot.php` → `bazaar`), never scatter numbers across views.

### 2.2 Seller and character (validated by the server upon creation)

Account: only **one** active auction per account; 2FA; transferable coins ≥ fee. Character: level ≥ 8; no house, no bid on house, no house transfer; not in a guild and no invite; no offers on Market; no scheduled exclusion; no skull; in protection zone; no logout block. Married can: is divorced at sale.

While the auction is pending, active, or awaiting payment, **the character cannot log in** (`protocolgame.cpp`, `isPlayerOnAuction`). Therefore, its data remains frozen and the site can read the game tables directly for the details page. The site already blocks deleting character/account in this state (`CharacterController`, `AccountExtrasController`).

### 2.3 States

The auction starts **at the next server save** after creation (`start_at`). The cycle only runs at server save and server startup. Therefore, between `end_at` and the next server save, the auction continues with `status = 1` in the database: **the site must treat `end_at <= now` as closed** (no bid, label "Processing").

| `status` | Server | Label on site (RubinOT) | Note |
|---|---|---|---|
| 0 | Pending | "Starting Soon" / "About to Start" | Appears in My Auctions; does not appear in Current Auctions |
| 1 and `end_at > now` | Running | "Active" | Accepts bid |
| 1 and `end_at <= now` | Running (unprocessed) | "Processing" | Does not accept bid |
| 2 | AwaitingPayment | "Processing" | Winner has until `payment_due_at`; the cycle attempts to charge at each server save |
| 3 | Finished | "Completed" | Sold (`bidder_account_id` filled) or ended without bid |
| 4 | Cancelled | "Cancelled" (or "Aborted", see 2.6) | |
| 5 | Annulled | "Cancelled" | Winner did not pay |

`STATUS_LABELS` in `app/Support/Bazaar.php` already exists; add the case "status 1 expired = Processing" and differentiate "Sold" from "No bids" in status 3.

### 2.4 Bid (what remains to be built)

Tibia rules (FAQ 192 and 196), which the site must reproduce:

- Only with a logged-in account; **the seller cannot bid on their own auction**.
- The player specifies the **maximum limit** they are willing to pay (proxy bid, eBay style). They only pay what is necessary to stay ahead.
- Only **transferable coins** count (`accounts.coins_transferable`).
- When placing a bid, **10% of the limit is reserved** (minimum **51**). Ex.: limit 1,000 → reserve 100; increase to 2,000 → total reserve 200 (reserve plus 100).
- **Bid cannot be cancelled**.
- Won and have balance: the server deducts at the end (uses the reserve first). Won without balance: 7 days to obtain the coins; if not obtained, the reserve is lost and the auction is annulled.

FAQ example (starting price 700): X sets limit 900 → X leads; Y sets 800 → X continues, price rises to ~801; Y sets 1,000 → Y leads paying ~901. The FAQ is ambiguous regarding 1 coin in the case of a single bidder; **adopted rule** (see decisions in section 9):

```
minimum next bid = current_bid > 0 ? current_bid + 1 : start_bid

new bid L from account A (L >= minimum already validated):
  if there is no leader:         leader = A, bid_limit = L, current_bid = start_bid
  if A is already the leader:    can only raise their own limit (L > bid_limit); current_bid stays unchanged
  if L > bid_limit (leader B):   leader = A, current_bid = min(bid_limit + 1, L), bid_limit = L   → B is outbid
  if L <= bid_limit:             B remains leader, current_bid = min(L + 1, bid_limit)          → A is immediately outbid
```

Draw (L == leader limit): the winner is the one who bids first. Show the user, after the bid, whether they are winning or have been surpassed at that moment.

**Contract with the server** (the cycle reads exactly this):

- `character_auctions.current_bid` = price the leader pays; `bid_limit` = leader limit; `bidder_account_id` = leader account. The cycle considers "has bid" when `bidder_account_id <> 0 AND current_bid > 0`.
- `character_auction_bids` = one line per bid: `auction_id`, `account_id`, `bid_limit`, `reserved` (reserve **added** by that bid), `created_at` (Unix). The cycle sums `reserved` per account.
- Reserve = move coins: `coins_transferable -= X`, `coins_reserved += X` in the same account, and register in `coins_transactions` + `store_history` as the server does (`recordCoins`, description type `Character Auction bid reserve (Name)`).
- At the end, the server returns the reserve of the loser, uses the winner's reserve, charges the remainder, pays the seller (`price − commission`), consumes the fee, and moves the character.

**Reserve of the surpassed player: returned immediately** (decision 1). Zero `reserved` on the lines of the surpassed account and return the coins to transferable, in the same transaction. The server continues to return at the end what is still reserved, so both sides remain consistent. The surpassed account that makes a new bid pays the reserve again.

**Transaction** (mandatory, the cycle uses `SELECT ... FOR UPDATE` on the same line):

1. `SELECT ... FROM character_auctions WHERE id = ? FOR UPDATE` (connection `canary`).
2. Validate: `status = 1`, `start_at <= now < end_at`, account ≠ seller, `L >= minimum`, `L <= 999,999,999`, leader rule (above).
3. Calculate the new reserve of the account: `max(51, ceil(L × 10%)) − sum(account reserved amounts in this auction)`; if > 0, `SELECT coins_transferable FROM accounts WHERE id = ? FOR UPDATE` and require balance.
4. Write the line in `character_auction_bids`, move coins, update the auction, return the reserve of the surpassed player (if the decision is "immediately").
5. Commit. Any error → rollback and message.

Validation in PHP with Form Request (`PlaceBidRequest`) and business logic in a class in `app/Support` (e.g., `BazaarBidding`), testable without HTTP.

Messages (same as RubinOT, already in pt-BR): "You need to be logged in to place a bid.", "Please enter a valid bid value.", "You cannot bid on your own auction.", "Your bid is too low.", plus "Insufficient transferable coins for the reserve of X." and "This auction has already ended."

**Screen flow** (same as RubinOT): numeric field + "Place Bid" button on card → **Confirm Bid** page (`/bazaar/{id}/bid?amount=N`) showing character, current bid, minimum, your limit, **reserve that will be made**, transferable balance after reserve, "bid cannot be cancelled" notice → confirm button (POST, CSRF, `data-confirm` optional) → back to auction with `<x-status />`. Throttle on route (e.g.: `throttle:20,1`).

### 2.5 End and transfer (already done by server; site only shows)

- Sold: character goes to buyer's account (`players.account_id`), leaves guild, loses invites, divorce, hirelings get new name, leaves buyer's VIP list. Stays in the **same world**. Takes everything: inventory, depot, inbox, store inbox, stash, outfits, mounts, skills, quests, achievements, blessings, charms, bestiary etc. (FAQ 198).
- Seller receives `price − floor(price × 12%)` in **transferable** coins. On official these coins can become non-transferable for up to 120 days (FAQ 199); **here not** (decision 4).
- Only account transfer via auction (FAQ 193); no direct sales exist.
- Auction without bid: ends, fee not returned.

### 2.6 Cancel and abort

RubinOT separates two buttons in "My Auctions", which match `cancelOutcome` of the server:

| Action | When | Fee | RubinOT text |
|---|---|---|---|
| **Abort Auction** | `status = 0` (has not started yet) | **returned** | "Fee will be refunded" / "Auction aborted successfully. X coins were refunded." |
| **Cancel Auction** | `status = 1`, no bid | **lost** | "No refund" / "Auction cancelled successfully. Note: No refund for cancelled auctions." |
| — | Already has bid | impossible | — |

The site needs to reproduce `CharacterAuction::cancelAuction` in PHP (same transaction: lock auction, return or consume fee of `coins_reserved`, return bid reserves, `status = 4`, `finished_at`). Authorization by Policy (`AuctionPolicy::cancel`: auction owner). Suggestion: record the difference aborted/cancelled (today both become 4); can infer by `finished_at < start_at`.

Other cases from FAQ 201 (account deleted/frozen, technical error) are from server/support; not included in site now.

---

## 3. Pages and routes

RubinOT uses a JSON API (`/api/bazaar?…`, `/api/bazaar/{id}?view=summary`, `/api/bazaar/{id}/watch` POST/DELETE, `/abort`, `/cancel`, `history`, `myauctions`, `mybids`, `mywatched`). We use Blade + pure JS, so:

| Route (name) | Method | What it does | Exists? |
|---|---|---|---|
| `/bazaar` (`bazaar`) | GET | Current Auctions (status 1, `end_at > now`) | Yes |
| `/bazaar/history` (`bazaar.history`) | GET | Ended in the last 30 days, filter "Only bought" | Yes (filter missing) |
| `/bazaar/my-auctions` (`bazaar.mine`) | GET | Account auctions: about to start, in progress, finished, cancelled | Yes |
| `/bazaar/bids` (`bazaar.bids`) | GET | Auctions where the account bid + "My Bid Limit" + winning/exceeded | Yes (status missing) |
| `/bazaar/watched` (`bazaar.watched`) | GET | Favorites | Yes |
| `/bazaar/{auction}` (`bazaar.show`) | GET | **Auction Details** with tabs | No |
| `/bazaar/{auction}/summary` (`bazaar.summary`) | GET | HTML fragment of **Summary** (modal), loaded by `fetch` | No |
| `/bazaar/{auction}/bid` (`bazaar.bid`) | GET | **Confirm Bid** | No |
| `/bazaar/{auction}/bid` (`bazaar.bid.store`) | POST | Records the bid | No |
| `/bazaar/{auction}/cancel` (`bazaar.cancel`) | POST | Cancel (with or without fee refund) | Yes |
| `/bazaar/{auction}/watch` (`bazaar.watch`) | POST | Favorite (already exists) | Yes |

All user pages require login (`auth`); the list and details are public.

---

## 4. Design

### 4.1 Tokens

RubinOT's light theme is ours (`resources/css/app.css` already has the same colors). Map to avoid inventing hex:

| RubinOT | Our token |
|---|---|
| `--box-content-bg #f4ecd8` | `bg-parchment` |
| `--box-inner-bg #d4c4a8` | `bg-surface` |
| `--box-inner-border #b8a888` | `border-line` |
| `--text-muted #5c4033` | `text-muted` |
| `--foreground #3d2314` | `text-ink` |
| `--text-link #1a4d7a` | `text-link` |
| `--color-danger #c0392b` | `text-danger` / `border-danger` |
| `--color-primary #c4a24d` | `text-primary` |
| primary button (blue gradient) | `<x-button>` (variant `primary`) |

The `.bz-*` current classes in `app.css` have loose hex values (`#a8730a`, `#b8ab92`, `#e0a800`, `#fff3`): replace with tokens when refactoring (rule 2 of CLAUDE.md).

### 4.2 Filter Panel

Inside `<x-panel title="Current Auctions" icon="...">`, short description, and a filter box with **3 tabs** (buttons with `aria-pressed`), "Clear Filters" and "Apply" in the header:

- **General**: Worlds (multiselect) + World Category ("(all PvP types)", Open, Optional, Retro); Vocations (multiselect: Sorcerer, Druid, Paladin, Knight, Monk); Min–Max Level; Current Bid Min–Max; Sort by (End Date, Start Date, Current Bid, Level, Name) + direction ("lowest / oldest", "highest / newest"); Search with selector **Character Name / Item Name**.
- **Skills**: skill type (Axe, Club, Distance, Fist, Magic Level, Shielding, Sword, "(no skill type)") + min–max; Magic Level min–max.
- **Extras**: Charm Points, Boss Points, Linked Tasks (min–max each).

Currently we only have vocation, level, bid, name, and sorting. World only makes sense if there is more than one world; with a single world, hide. "Item Name" requires search in `player_items`/`player_depotitems`/`player_inboxitems`/`player_stash` by id → requires the item name table (see 6).

Counter "Results: 1,139" and numbered pagination (`<x-pagination>`) above and below the list.

### 4.3 Auction card (list)

Grid with 14 px spacing; card `bg-surface`, corners 10 px, light shadow, 12 px padding. **Red border (`border-danger`) when less than 1 h remaining**; remaining time also in red.

```
┌──────────────────────────────────────────────────────────────────────────┐
│ Character Name (link)                                     [👁 Summary] [☆]│
│ Level: 254 | Vocation: Master Sorcerer | Male | World: Auroria            │
├─────────┬────────┬───────────────────────────────────┬───────────────────┤
│ outfit  │ 2×2    │ Auction Start:   Dec 07, 15:02     │ [ amount        ] │
│ 64 px   │ items  │ Time Left:       11m 41s           │ [ Place Bid     ] │
│ animated│ 33 px  │                  Dec 09 2026 15:00│ ✓ You are         │
│         │        │ Current Bid:     51 ◎             │   winning         │
├─────────┴────────┴───────────────────────────────────┴───────────────────┤
│ ◇ 131 distance fighting (Loyalty bonus not included)                     │
│ ◇ 36 Magic Level (Loyalty bonus not included)                            │
└──────────────────────────────────────────────────────────────────────────┘
```

- **Header**: name in `text-link` 14 px semibold (goes to details); line `text-xs text-muted` with level, vocation, gender, and world (world in `text-link`). On the right, **Summary** button (icon `scan-eye`, text hidden on mobile) and **star** (favorite; filled when favorited).
- **Body** (flex that breaks on mobile):
  1. 68×68 box with the character's **animated outfit** (looktype + colors + addons).
  2. 2×2 grid of **4 highlighted items** (33×33, `title` with name; "x5" in corner if quantity > 1; "[Tier N]" in tooltip). Hidden on mobile.
  3. Dates and price block: Start; Remaining Time (+ small end date below); "**Minimum Bid**" when no bid, "**Current Bid**" when there is; value with `<x-coin />` (transferable coin).
  4. Bid box (width 144 px; 100% on mobile): numeric input and `<x-button size="sm">Place Bid</x-button>`. If the account has bid: **Winning** badge (green) or **Outbid** (red) with its limit. If owner: no bid box.
- **Footer** (top border): up to 5 **sale arguments** in text, each with category icon (12 px). Icons = `CharacterAuctionHighlightCategory` 0–14 (Skills, Gold, Achievements, Blessings, Store Items, Store Assets, Quests, Bestiary, Cyclopedia Map, Prey/Hunting Tasks, Daily Reward Streak, World Transfer, Exaltation, Bosstiary, Promotion Points). Extract icons from client (`usp-category-N`), do not copy from RubinOT.

In **History**, the card swaps the bid box for the status (Completed/Cancelled/Processing) and "Winning Bid"; in **My Auctions**, for "Abort Auction"/"Cancel Auction" with the refund notice.

See components (rule 1 of CLAUDE.md): `<x-bazaar.card>`, `<x-bazaar.outfit>`, `<x-bazaar.item-slot>`, `<x-bazaar.highlight>`, `<x-bazaar.bid-box>`, `<x-bazaar.countdown>`, `<x-bazaar.filters>`.

**Countdown**: render on the server (`Bazaar::remaining`) and update via JS with `data-countdown="{end_at}"` in `resources/js/app.js` (format "3d 4h", "1h 56m", "11m 41s" in the last hour). Dates in `America/Sao_Paulo`, format "09 Dec 2026, 15:00".

### 4.4 "Summary" Modal

Opens over the list (Esc closes, locks scroll), loaded by `fetch` from `bazaar.summary` and cached in JS. Content:

- Top: outfit 56 px, name (link), "Level · Vocation · World", highlight chips (e.g., "Soul War available", "Primal Ordeal available" — derived from quest storages).
- Two columns (`270px | 1fr`, one column on mobile):
  - **Left**: Current Bid/Minimum and Time Remaining; 4×N grid of highlighted items; skills in 2 columns (Magic Level, Fist, Club, Sword, Axe, Distance, Shielding, Fishing; the highest highlighted); Achievement Points, Charm Points, Boss Points, Charm Expansion; "Extras" with ✓/✗: Hunting Task Slot, Permanent Prey Slots, Weekly Task Expansion; Hirelings (quantity, jobs, outfits).
  - **Right**: compact tabs **Store Items**, **Outfits**, **Mounts**, **Gems**, **Bestiary**, **Quests**, with "Showing X of Y".
- Footer: button **Open full auction** → `bazaar.show`.

### 4.5 Details page (`/bazaar/{id}`)

Reference: `TibiaWiki/Rubinot/View Bazaar - RubinOT.html` (auction #322168). RubinOT loads everything with **one** call (`/api/bazaar/{id}`) and paginates tabs in the browser. We render on the server: General tab on load, others via `?tab=items` (normal link, works without JS) or `fetch` of the fragment.

**Structure (top to bottom):**

1. **Back to Auctions** (`<x-back-link>`).
2. **Hero** (flex, `space-between`):
   - left: subtitle `AUCTION DETAILS · #322168` (10 px, uppercase, spacing .12em, `text-muted`); **name** large (22–28 px, bold, `text-link`, link to character page); line `Level: 1982 | Vocation: Master Sorcerer | Female | World: Auroria` (12 px, `text-muted`);
   - right: **status badge** (190 px box, `bg-surface`, border `border-line`): small label `STATUS` and status in 17 px with icon — **Active** green, **Aborted/Cancelled** `text-danger`, and the rest (Starting Soon, Processing, Completed) in `text-ink`.
3. **Summary** (box `bg-surface`, 14–16 px padding):
   - main line (flex that wraps): **portrait** 68×68 with animated outfit and **New** badge in top-left corner (auction started recently — suggest < 24 h); **2×2 item grid** (33 px) with **tier** in brown badge in corner (`#aa7626` → create token `--color-tier`); **dates** (Auction Start; Remaining Time with clock icon; small end date to the right); **price** separated by left border: "Minimum Bid:"/"Current Bid:" small and value in 23 px `text-link` with 18 px coin;
   - **bid bar** (top border, right-aligned): input 120 px + "Place Bid" button with icon `gavel`. Same rules as list (owner doesn't see; closed auction doesn't see). If account placed bid: "Winning"/"Outbid" to left of bar;
   - **sale arguments** (top border): up to 5 lines with category icon (14 px) + text in `text-muted` 12 px.
4. **"Character Details" panel** (`<x-panel>`): grid `158px | 1fr`:
   - **vertical tab menu** on left (rounded box, 39 px buttons with 15 px icon + 11 px text semibold + arrow `chevron-right` only on active tab; active with box header background and white text). On tablet becomes wrapping line; **on mobile becomes a `<select>`** "Character Details";
   - **content**: section title (16 px, bold, `text-link`, 19 px icon, bottom border) and tab content. Tables 12 px with zebra lines.
5. (Admin) red box with internal auction info — staff only.

**Tabs, icon (Lucide), what to show and where from in Canary:**

| Tab | Icon | Content (RubinOT) | Source in our DB | Do it? |
|---|---|---|---|---|
| **General** | `layout-dashboard` | Two tables side by side (one column on mobile). **Table 1**: Health Points, Mana Points, Capacity, Blessings (`29/8` = charges/types), Mounts, Outfits, Titles. **Table 2 — skills with progress bar**: Axe, Club, Distance, Fishing, Fist, **Magic Level (blue bar)**, Shielding, Sword (green bars), each with level + `%` (2 decimal places). **List**: Creation Date, Experience, Gold, Achievement Points, Charm Expansion (yes/no), Available/Spent Charm Points, Available/Spent Minor Charm Echoes, Daily Reward Sequence, Hunting Task Points, Linked Tasks, Permanent Weekly Task Expansion, Permanent Prey Slots, Prey Wildcards, Hirelings, Hireling Tasks, Hireling Outfits, Exalted Dust (`663/4600`), Boss Points, Wheel Points (`8/1968`) | `players` (healthmax, manamax, cap, experience, balance + gold in items, maglevel/manaspent, skill_*/skill_*_tries, prey_wildcard, task_points, boss_points, forge_dusts/forge_dust_level), `player_charms`, `player_prey`, `player_taskhunt`, `player_hirelings`, `player_wheeldata`, `kv_store` (achievements/points, titles), outfit/mount storage. **% skill** requires the Canary vocation tries formula (`vocations.xml`: skill base and multiplier). **Creation Date**: Canary does not save; show only if exists (`player_options`/site) | Yes |
| **Items** | `backpack` | Total unique items, search, item grid with quantity and tier; tooltip with imbuements and charges; pagination | `player_items`, `player_depotitems`, `player_inboxitems`, `player_stash` (sum by item id + tier; attributes in BLOB) | Yes |
| **Cosmetics** | `sparkles` | Sub-tabs with counts: Outfits (with the 2 addons marked), Mounts, Familiars, Auras, Login Screens; "Showing X of Y" | `player_storage`: range `PSTRG_OUTFITS_RANGE_START` (10.001.000+) and `PSTRG_MOUNTS_RANGE_START` (10.002.001+, 31 bits in 31), `PSTRG_FAMILIARS_RANGE_START` (10.003.000+). Auras/Login Screens: no system on server | Outfits, Mounts, Familiars |
| **Blessings** | `shield-check` | Blessing name + quantity | `players.blessings1..8` | Yes |
| **Charms** | `zap` | Charm name, type, degree, cost | `player_charms` | Yes |
| **Titles** | `crown` | Unlocked titles | `kv_store` `titles` | Yes |
| **Bestiary** | `book-open` | Monster, kills, completed; search; pagination | `player_storage` `STORAGEVALUE_BESTIARYKILLCOUNT + raceId` + monster table (raceId → name, kills to complete) | Yes (needs monster table) |
| **Mastery** | `crown` | Monster, mastery (bonuses gained 1/2/3) | no confirmed equivalent | Not for now |
| **Bosstiary** | `trophy` | Boss, stage, kills; search | `player_bosstiary` | Yes |
| **Gems** | `gem` | Gem, level, Mod 1/2/3 (mastery, lesser/regular/supreme bonuses) | `player_wheeldata` (BLOB) | Later |
| **Proficiency** | `sword` | Weapon, level, XP, mastery, active perks | `kv_store` `weapon-proficiency` (by weapon id) | Later |
| **Battlepass** | `trophy` | Season, deluxe, store points, redeemed steps | RubinOT system; we don't have it | No |
| **Quests** | `scroll-text` | Quest, missions done/in progress; search | `player_storage` + quest map (storages → name/mission) | Later (needs map) |
| **Achievements** | `trophy` | Total, search, name, points, grade (Normal/Rare/Elite), date | `kv_store` `achievements` (`unlocked`) + server achievements list | Yes |
| **Bounty** | `target` | Bounty points, reroll tokens, effects (damage, life steal, loot, double bestiary) with level/value | `players.bounty_points_earned` + server system (confirm) | Later |
| **Hirelings** | `bot` | Quantity, unlocked jobs, outfits, list (outfit, gender) | `player_hirelings` + job/outfit storages | Yes |

Implementation notes:

- **`kv_store` stores serialized values (Canary protobuf)**: PHP needs a reader for the types used (integer, string, map). Do this once in `app/Support/CanaryKv.php`.
- Tabs that depend on client/server data tables (item names, monsters by raceId, quests, achievements) are deferred until after importing that data (section 6). Until then, the tab does not appear.
- Since the character does not log in during the auction, data does not change: **cache per auction** (`Cache::remember("bazaar.details.$id", …)`) and build everything in a class (`app/Support/BazaarCharacterDetails`), never in the view.
- New components: `<x-bazaar.hero>` (name + status badge), `<x-bazaar.summary>` (top summary, reused in the "Summary" modal of the list), `<x-bazaar.skill-bar>`, `<x-bazaar.tabs>` (vertical menu + select on mobile, JS with `data-*` in `app.js`).

**RubinOT Bid Confirmation Screen** (same CSS file): central column of 680 px; header with icon in 48 px box + 23 px title + subtitle; **value box** large (uppercase label and bid in 38 px `text-link` with the coin); below, 3 columns with character/level/world etc. (`dt` in uppercase 10 px); **warning** with left gold border; buttons left-aligned. Our current screen uses `<x-table variant="info">`; we can bring this look when we redo the Bazaar screens.

---

## 5. Security and precautions

- **Race with the server**: every bid/cancellation in a transaction with `FOR UPDATE` in the auction and account, on connection `canary`. The cycle does the same, so there is no half-bid sale.
- Never accept a bid with `end_at <= now`, even with `status = 1`.
- Coins: transferable only; never leave `coins_transferable` negative; record all movement in `coins_transactions` and `store_history` (appears in the player's "Store History").
- Seller's own bid: block via **account**, not via character.
- Throttle on POST routes; CSRF; Policy to cancel; never trust `amount` from the query string on confirmation (revalidate on POST).
- Maximum value: 999,999,999 (server limit) and positive integer.
- Account deletion with active bid: the FAQ (RubinOT `terminationReqNoBids`) requires "no active bids" — add this check in `AccountExtrasController` along with the auction check.

---

## 6. Missing visual features

1. **Item images** by client id (RubinOT uses `objects/hd/{id}.gif`). Extract from our client (folder `PARSE-CLIENT`) for `public/images/items/{id}.gif` + a names file (id → name) for tooltip and the "Item Name" filter.
2. **Animated outfit** (looktype, colors, addons, mount). RubinOT generates an 8-frame strip and animates with CSS `steps(8)`. Needs an outfit generator (endpoint that builds the PNG from sprites) — also useful for the character page.
3. **Category highlight icons** (`usp-category-0…14`) and transferable coin (we already have `<x-coin />`).

Without this, the card works with fallback (no image, text only), so we can deliver the bid earlier.

---

## 7. Tests (feature, PHPUnit)

- Bid: first bid; bid below minimum; seller trying to bid; auction expired (`end_at` passed with status 1); pending auction; insufficient balance for deposit; surpass leader (price = old limit + 1); bid lower than leader's limit (leader continues, price rises); leader raising own limit (deposit only for difference); minimum deposit 51; return of deposit from surpassed.
- Cancel/abort: pending returns fee; active without bid loses fee; with bid is rejected; only owner.
- Pages: list, details, summary, confirm bid (logged in and logged out).

The price/deposit rule should stay in a pure class to have unit test equal to `character_auction_rules_test.cpp` of the server.

---

## 8. Suggested order

1. **Bid** (rule + transaction + confirm + messages) and expiring/surpassed status in "My Bids". Fix text "bids in game".
2. **Abort/Cancel** in "My Auctions".
3. **New card** from list (components, countdown, last-minute border, highlighted items, category icons).
4. **Details page** with tabs that have data.
5. **Summary Modal**.
6. Skills/Extras filters, "Item Name", "Bought only".
7. Item images and outfit generator.

---

## 9. Decisions (taken on 09/12/2026)

1. **Deposit from surpassed: returned immediately.** The site zeroes the `reserved` of the surpassed account lines and returns coins to transferable in the same transaction as the new bid.
2. **First bid can equal initial price** (`L >= start_bid`). After that, minimum = `current_bid + 1`.
3. **No end extension** (no anti-sniping). `end_at` is fixed.
4. **Sale coins do not stay blocked:** seller receives transferable, as the server already does. Nothing changes in C++.
5. **Minimum duration remains 1 day** (maximum 28). `config.lua` stays as is.
6. **2FA not required to bid**; only seller needs it (server already charges this on creation).

---

## Sources

- RubinOT: saved pages `TibiaWiki/Rubinot/Bazaar - RubinOT.html` (list) and `View Bazaar - RubinOT.html` (details), with JS/CSS bundles.
- Official Tibia FAQ, topic *Character Auctions*: <https://www.tibia.com/support/?subtopic=gethelp&topicid=72> (entries 132, 191, 192, 193, 195, 196, 197, 198, 199, 200, 201, 202, 203, 220).
- Duration 2–28 days and 12% commission (not confirmed in FAQ): <https://www.tibiaqa.com/19216/how-long-does-an-auction-to-buy-a-character-take>, <https://www.tibiaqa.com/19228/what-happens-selling-price-commission-character-trade-doesnt-through>.
- Our server: `meu-server/canary/canary-main/src/game/character_auction/`, `config.lua` (lines 400–409), `data-otservbr-global/migrations/63.lua`.
