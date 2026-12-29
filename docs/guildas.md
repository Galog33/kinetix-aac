# Guilds — survey of rules, features, and pages

Base to build the complete guild system for the site. Combines three sources:

1. what the site **already has** today;
2. how the **server (Canary, `meu-server/canary/canary-main`)** reads and writes guilds — this becomes a mandatory rule, because the site and the game use the same database;
3. how **Official Tibia / RubinOT** works (reference for screens), adapted for our server.

> **Kinetix world (2026-12-29):** there the guild is founded and managed **in the game**, in the client's guild window, and
> the website only shows it. The sections below apply to Canary worlds. See section 0.

---

## 0. Kinetix worlds: read-only

The server keeps guilds in memory while it is running. If the website wrote to the database, the game would not see the
change and could overwrite it.

| Piece | Role |
|---|---|
| `App\Support\GuildTables` | `isReadOnly()` tells whether the world is a Kinetix one; `from()`, `join()` and `log()` return the Kinetix tables with Canary column names, so the pages use a single query |
| `App\Support\GuildEmblem` | Draws the emblem made in the game: pattern, two colors and symbol (`public/images/guild/symbols.png`, 32 symbols of 32x32) |
| `App\Support\GuildLogEntry` | Text and icon for each of the 36 guild log types |
| `EnsureGuildsOnSite` (middleware) | On every route that changes a guild, staff ones included: on Kinetix it redirects back with a notice |
| `GuildPolicy` | On Kinetix nobody can edit; the log stays members-only |
| `x-guild.in-game`, `x-guild-war.fees`, `x-guild.logo :emblem` | Notice, war fees and emblem (examples in `/dev/ui`) |

- **Shows:** list, search, emblem, description, members, invitees, guild hall, wars (active, declared, history, fees and
  prize), 30-day log (members) and the invitations in My Account.
- **Staff:** sees the guild in the panel, but cannot clear texts, rename or disband.
- **Tests:** `tests/Feature/GuildKinetixTest.php`.

---

## 1. What already exists on the site

| Page | Route | Status |
|---|---|---|
| Guild list + search | `GET /guilds` (`guilds`) | Ready. Logo is just the initial (`<x-guild.logo>`), description uses `guilds.motd`. |
| Create guild | `GET/POST /guilds/create` (`guilds.create`, `guilds.store`) | Ready: name 3–29 letters/numbers/space, leader without guild, level ≥ `ot.guilds.min_level` (8), offline, account password. |
| Guild page | `GET /guilds/{name}` (`guilds.show`) | Ready: data, leader, guild hall, members with rank/vocation/level/online. Already calculates `canManage` (rank ≥ 2) and `isMember`, but **does not use** yet. |
| Applications | `/guilds/{name}/applications` | Ready: apply (msg 255), accept/reject (rank ≥ 2, character offline), cancel. Site table `guild_applications`. |
| Wars | `GET /guild-wars`, `/guild-wars/{war}` | Read-only: active, history, top 5, war kills. |

**Remaining:** invites, leader panel (members, ranks, titles, expel, transfer leadership, dissolve), leave guild, real logo and description, open/close applications, declare/accept/reject war, member join date.

---

## 2. How the server handles guilds (facts that become rules)

### 2.1 Tables (database `canary`)

| Table | Fields | Who writes |
|---|---|---|
| `guilds` | `id, name (unique), ownerid (unique, FK players CASCADE), creationdata, motd (255), level, residence, balance, points` | Site creates/edits. **The game writes `balance`.** |
| `guild_ranks` | `id, guild_id, name, level` (3 leader, 2 vice, 1 member) | Trigger `oncreate_guilds` creates the 3 ranks; site edits names. |
| `guild_membership` | `player_id (PK), guild_id, rank_id, nick (15)` | **Site only.** The game only reads, on login. |
| `guild_invites` | `player_id, guild_id, date` | Site only. The game uses only in Char Bazaar. |
| `guild_wars` | `id, guild1, guild2, name1, name2, status, started, ended, frags_limit, payment, duration_days` | Site creates/accepts; game ends. |
| `guildwar_kills` | `killer, target, killerguild, targetguild, warid, time` | Game only. |
| `houses.guildid` | guild hall | Game. |

Status of `guild_wars`: `0` invite · `1` active · `2` rejected · `3` cancelled · `4` ended.

### 2.2 Game behavior

1. **All guild data is read on login.** `loadPlayerGuild` reads `guild_membership`, the rank, and the list of active wars. Changes made by the site to an **online** character only take effect on their next login.
2. **The guild stays in memory as long as there is an online member** (`Game::addGuild`), with name, ranks, and `balance`. It is removed from memory when the last member logs off, and then the game **writes `balance`** back.
   - Renaming rank with online members: those who are online continue to see the old name until the guild unloads.
   - **The site can never alter `guilds.balance`** with the guild loaded: the game overwrites it afterward.
3. **MOTD (updated on 18/12/2026):** `IOGuild::loadGuild` now reads `motd` when the guild is loaded. In-game, the leader and vice-leader edit the message via the "Edit guild message" menu in the guild tab (client 15.40 packets 0x9B/0xAE/0x9C); the server truncates at 255 characters, saves to `guilds.motd` (`IOGuild::saveGuildMotd`), and re-sends to the channel. Changes made by the site while the guild is already loaded only reach the game via `guild_motd.lua` (on the next login of a member) or when the guild unloads and reloads. The game also **saves `motd`**: what the site shows is the last text saved by either of the two.
4. **War (kills):** in `onDeath` (`data/scripts/creaturescripts/player/death.lua`), if victim and killer are in different guilds with war `status = 1`, it saves to `guildwar_kills`, announces the scoreboard in both guilds' channels, and if either side reaches `frags_limit`, it ends (`status 4`) and announces "X has just won the war against Y".
   - **`frags_limit = 0` ends the war on the first death** (`kills >= 0`). The site must require a limit ≥ 1.
   - The war only counts for those who log in **after** it starts (the list of wars is loaded on login).
5. **Time-based end:** the globalevent `UpdateGuildWarStatus` (every 60 s) sets `status 4` when `ended != 0` and `ended < now`. Then, upon acceptance, the site saves `started = now` and `ended = now + duration_days × 86400`.
6. **On server startup** (`server_initialization.lua`) it runs `DELETE FROM guild_wars WHERE status IN (0, 2, 3) ...`. **All pending war invites disappear when the server restarts**, and rejected/cancelled ones do not remain in history. Requires a patch (section 6).
7. **`payment` (war fee) is not used by the game.** Charging a fee from the guild bank via the website conflicts with item 2 (the game overrides `balance`).
8. **Guild Bank** (NPC banker): any member can deposit/view balance; **only rank ≥ 2 can withdraw** ("guild withdraw").
9. **"Guild Leaders" Channel:** only characters with rank level 3.
10. **Char Bazaar:** a character in a guild **or with an invite in `guild_invites`** cannot be auctioned; when the auction concludes, the game deletes their membership and invites.
11. **`guilds.ownerid` has FK with `ON DELETE CASCADE`:** deleting the leader character **deletes the entire guild** (ranks, members, wars). The server deletes characters with `deletion` expired on startup. That is: **you cannot leave the leader to be excluded** without first passing leadership.

---

## 3. Rules for each feature

### 3.1 Create guild *(exists)*
- Logged account, password confirmed, account character **alive, not in a guild, offline**, level ≥ minimum (config).
- Name: 3–29 characters, starts with a letter, letters/numbers/simple space, unique (case-insensitive).
- On creation: the founder becomes a member with rank level 3 and `guilds.ownerid`; their pending applications are removed.
- **To add:** the founder cannot have scheduled deletion; delete their invites (`guild_invites`) on creation.
- No "forming" phase: the guild is valid as soon as it is created, with no minimum members or time limit (decision 7.1).

### 3.2 Invite characters *(leader and vice)*
- Invite by **character name** → line in `guild_invites (player_id, guild_id, date)`.
- Target must: exist, not be marked for deletion, not be in a guild, not have a pending invite from this guild.
- The guild sees the "Invited" list (name, date, who invited) and can **cancel** invites.
- The invitee sees the invite on the guild page and in **My Account**, and can **accept** or **decline**.
- Accept: character offline (same rule as today), not in a guild → joins at lowest rank; delete **all** invites and remove their pending applications.
- Invite does not expire (leader cancels).
- No member limit per guild (decision 7.6).

### 3.3 Applications *(exists; adjustments)*
- **Open/close applications** (leader and vice) — the RubinOT screen shows "Guild is accepting applications". Closed: no new applications; pending ones continue.
- Block "Cannot apply" explaining the requirements (as in the screenshot): account character, no guild, no pending application in this guild.
- Each character has **at most 1 pending application in total**, in any guild (decision 7.6). To try another guild, cancel the current one.
- Accept/Reject: already done (rank ≥ 2, target offline). Upon accepting, also delete the character's invitations.

### 3.4 Members *(panel)*
| Action | Who | Rules |
|---|---|---|
| Change rank | Leader: any member to any rank level 1–2 (including extras). Vice: only level 1 members among ranks level 1. | No one becomes level 3 here (that is "transfer leadership"). |
| Title (`nick`) | Leader and vice; the member themselves can edit their own | Max. **15** characters (column limit). Letters, numbers, space. Appears in-game as `Name (title)` after relogging. |
| Kick | Leader: anyone except themselves. Vice: only level 1. | If online, allowed with warning "valid on next login" (decision 7.2). |
| Leave guild | Any member, except the leader | Confirmation (`data-confirm`). |
| Transfer leadership | Only the leader | To a member (Tibia requires vice). Swap `ownerid`, the new leader goes to rank level 3 and the old one to level 2. Requires password. |
| Dissolve guild | Only the leader | Requires password. Block with active or pending war. Deletes the guild (CASCADE takes ranks, members, invitations). Bank balance is lost — warn. |

### 3.5 Ranks
- Leader renames ranks (name up to ~30 characters, unique within the guild).
- **Extra ranks** (decision 7.4): the leader creates new ranks with **vice (level 2)** or **member (level 1)** power — Canary accepts more than one rank per level, because the game looks up the rank by `id`. Never another rank level 3.
- Delete: only extra ranks and **only if they are empty**. The 3 originals cannot be deleted.
- Order in member list: rank level (highest first), then `id` of the rank.
- Vice moves members only among ranks level 1; leader moves among any ranks level 1 and 2.
- New member enters the **original** level 1 rank (the one with lowest `id`), not an extra.
- Screen warning: online members see the new name after everyone logs out of the game.

### 3.6 Guild Profile
- **Description** (long, RubinOT screen, "Description" block): up to ~1000 characters, plain text with line breaks. Save in website table.
- **MOTD** (`guilds.motd`, 255): short phrase, shown in quotes at the top. Currently the list uses the MOTD as description — switch to using the description (truncated) as in the print.
- **Logo**: upload PNG/GIF/JPG, up to 100 KB, resized to 64×64; no logo = default shield. Save in `storage/app/public/guild-logos/{id}.png`.
- Who can edit: leader and vice (decision 7.3).

### 3.7 Guild Wars
**Declare** *(leader only)*:
- Choose the enemy guild (search by name), **frag limit** and **duration in days**.
- Suggested ranges (Tibia): frags **10–1000**, duration **7–180 days**. Never `frags_limit = 0`.
- Cannot: against your own guild; if there is already a pending or active war between the two.
- Creates `guild_wars` with `status 0`, `started = now` (invitation date), `ended = 0`, `name1/name2` filled.
- Fee (`payment`): **not in the first version** (section 2.2, items 2 and 7).

**Respond** *(leader of the invited guild only)*:
- **Accept** → `status 1`, `started = now`, `ended = now + days`. Warning: "valid for anyone logging in from now on".
- **Reject** → `status 2`, `ended = now`.

**Cancel** *(declarer leader, only while `status 0`)* → `status 3`.

**Invitation expiry:** 72 h (this is what the server cleanup query already suggests). Show "expires in".

**End:** automatic by frags (game) or by time (globalevent). The site already calculates winner and "by limit".

**Surrender** *(leader only, war `status 1`, decision 7.5)*: asks for password and confirmation; records `status 4`, `ended = now` and the guild that surrendered. The winner becomes **the other side, regardless of the score**; the page shows "victory by surrender".
- Needs new column `surrender_guild` (int, default 0) in `guild_wars` — safe, because Canary always lists columns in queries. The winner calculation in `GuildWarController::wars()` will now check this column first.
- In-game: the kills query only counts wars `status 1`, so deaths after surrender no longer count; those online continue to see the war (skull/shield) until relog.
- In-game announcement ("X surrendered to Y") is not possible via the site; remains only on the page.

### 3.8 Public Guild Page (print improvements)
- Logo, world, founding date, MOTD in quotes, **Members** and **Guild Hall** cards, **Description** block.
- Member table: Rank (sortable), Name and Title, Vocation, Level, **Join date**, Status (online/offline), button to **hide offline**.
- Buttons: Wars (with count), Candidacies, and for members: **Manage** (rank ≥ 2) / **Leave guild**.
- "Guests" list (Tibia shows publicly: name + date).

### 3.9 My Account
- In the character list: guild and rank for each.
- "Guild Invites" block with accept/decline.
- **Block deleting a character that is a guild leader** (CASCADE, section 2.2 item 11) — message "transfer leadership or dissolve the guild first".

---

## 4. Permissions (summary)

| Action | Leader (3) | Vice (2) | Member (1) | Non-member |
|---|:-:|:-:|:-:|:-:|
| View guild, members, wars | ✔ | ✔ | ✔ | ✔ |
| Apply / accept invite | — | — | — | ✔ (character without guild) |
| Leave guild | ✖ | ✔ | ✔ | — |
| Edit own title | ✔ | ✔ | ✔ | — |
| Invite / cancel invite | ✔ | ✔ | ✖ | — |
| Accept / decline candidacy, open/close | ✔ | ✔ | ✖ | — |
| Others' titles, expel, change rank | ✔ all | ✔ level 1 only | ✖ | — |
| Description, MOTD, logo | ✔ | ✔ | ✖ | — |
| Ranks (rename/create/delete) | ✔ | ✖ | ✖ | — |
| Declare / accept / decline / cancel war, surrender | ✔ | ✖ | ✖ | — |
| Transfer leadership, dissolve | ✔ | ✖ | ✖ | — |

The "account rank" is the highest rank among the account's characters in the guild (`Guilds::accountRankLevel`, already exists). Implement as **`GuildPolicy`** (project rule: authorization in Policy/Gate).

---

## 5. Proposed pages and routes

| Page | Route (name) | Content |
|---|---|---|
| List | `GET /guilds` (`guilds`) | + real logo, truncated description. |
| Create | `/guilds/create` | Exists. |
| Guild | `GET /guilds/{name}` (`guilds.show`) | + description, join date, hide offline, guests, Manage / Leave buttons. |
| Candidacies | `/guilds/{name}/applications` | + open/close, requirements block. |
| **Manage** | `GET /guilds/{name}/manage` (`guilds.manage`) | Tabs: **Members** (rank, title, kick) · **Invites** (invite, cancel) · **Ranks** · **Profile** (description, MOTD, logo) · **Leadership** (transfer, dissolve). |
| Member actions | `POST /guilds/{name}/members/{player}/rank` · `…/nick` · `DELETE …/members/{player}` | |
| Leave | `POST /guilds/{name}/leave` (`guilds.leave`) | |
| Invites | `POST /guilds/{name}/invites` · `DELETE /guilds/{name}/invites/{player}` · `POST …/invites/{player}/accept` · `…/decline` | Accept/decline also in My Account. |
| Profile | `PUT /guilds/{name}/profile` · `POST …/logo` | |
| Ranks | `PUT /guilds/{name}/ranks` (rename) · `POST …/ranks` (create) · `DELETE …/ranks/{rank}` (delete empty) | |
| Leadership | `POST /guilds/{name}/leader` · `DELETE /guilds/{name}` | Password required. |
| **Guild wars** | `GET /guilds/{name}/wars` (`guilds.wars`) | Received/sent invites (accept, decline, cancel), "Declare war" form (leader), active and guild history. |
| Declare / respond | `POST /guilds/{name}/wars` · `POST …/wars/{war}/accept` · `…/decline` · `…/cancel` · `…/surrender` | |
| Wars (general) | `/guild-wars`, `/guild-wars/{war}` | Exist. |

Each controller with Form Request for validation, `data-confirm` on destructive buttons, project components (`<x-panel>`, `<x-table>`, `<x-field>`, `<x-badge>` for rank/status…).

---

## 6. Data and server changes

### 6.1 New tables in the site database
- `guild_profiles`: `guild_id (unique)`, `description (text, null)`, `logo_path (null)`, `applications_open (bool, default true)`, timestamps.
- `guild_member_joins` *(or an events log)*: `guild_id`, `player_id`, `joined_at` — Canary does not store join date. Current members show no date (display "—") or receive the guild creation date.
- *Optional:* `guild_events` (joined, left, kicked, rank, war) for a guild history — and from there derive the join date.
- Invites use the Canary table `guild_invites` (so Char Bazaar already blocks invited character). If you want to store "who invited", create a separate site column/table.

### 6.2 Patches in Canary
0. ✅ **`death.lua` — bug fixed (09/12/2026):** `handleGuildWar` and `checkAndUpdateGuildWarScore` called `local function`s declared further down in the file; in Lua this becomes global `nil`, so the first war kill gave an error and **no war kills were counted**. Now functions are declared before.
1. ✅ **`server_initialization.lua`** (done): change cleanup to not delete valid invites nor history:
   `DELETE FROM guild_wars WHERE status = 0 AND started + 72*3600 <= now` (and keep `2`/`3`, or delete them only after N days).
2. ✅ **`death.lua` → `endGuildWarIfLimitReached`** (done): only close if `fragsLimit > 0` (extra protection beyond site validation).
3. ✅ **MOTD in-game:** first implemented by the login script `guild_motd.lua` (copy `guilds.motd` to the guild in memory). On 18/12/2026 Canary began reading `motd` in `IOGuild::loadGuild` and saving it when the message is edited in-game; the script remains to pick up changes from the site with the guild loaded.
4. *(Optional, war tax): collect `payment` in-game (Lua accepts or not during leader login), never via the site.

---

## 7. Decisions made (09/12/2026)

1. **Guild in formation:** no. The guild is valid as soon as it is created.
2. **Online character:** mixed. Joining the guild (accepting an invite or application) requires the character to be offline. Kicking, changing rank and title are allowed with the notice "valid on next login".
3. **Profile (description, MOTD, logo):** leader and vice edit.
4. **Ranks:** rename the 3 standard ones **and** create extra ranks (vice or member level); delete only empty extras.
5. **War:** no tax for now (collect only in the future, within the server). **Surrender is accepted now.**
6. **Limits:** 1 pending application per character in total; no member limit.

---

## 8. Suggested order of implementation

1. ✅ `GuildPolicy` (skills `guild.*` in Gate) + Canary patches (6.2 items 0–2) + block character/account deletion by leader + block founding a guild with a character scheduled for deletion.
2. ✅ Invites (invite, cancel, accept, decline — on the guild page and in My Account) + "Leave guild". Still does not save who invited.
3. ✅ **Manage** panel (`/guilds/{name}/manage`): members (rank, title, kick) and ranks (rename, create extras up to 10, delete empty extras). The owner changes their own character's title on the guild page.
4. ✅ Profile (Manage panel, leader and vice): description (table `guild_profiles`), MOTD, logo (PNG 64×64 in `storage/app/private/guild-logos`, served by `/guilds/{name}/logo`) + public page with description, join date (`guild_member_joins`; existing members show "—") and hide offline.
5. ✅ Applications open/close (`guild_profiles.applications_open`) + requirements block + limit of 1 pending per character + character scheduled for deletion cannot apply.
6. ✅ Wars (page `/guilds/{name}/wars`, only leader acts): declare (10–1000 kills, 7–180 days), accept, decline, cancel, 72h expiration, surrender with password (column `surrender_guild`, winner = the other side).
7. ✅ Transfer leadership (only for a vice; the former leader becomes vice) and dissolve (blocked with active/pending war or online member; war history remains). Both require a password, in the Manage Leadership panel.
8. ✅ Event log (table `guild_events`, page `/guilds/{name}/events`, members only): foundation, invites, entries, exits, expulsions, ranks, profile, candidacies, leadership, and wars (for both guilds). Only what passes through the site; war end by kills/time remains on the Wars page. Deleted upon dissolution.
   ✅ MOTD in-game without recompiling: `data/scripts/creaturescripts/player/guild_motd.lua` reads `guilds.motd` on login and calls `guild:setMotd()` (valid from the next login; requires server restart or script reload).
   War rate remains outside (decision 7.5): when entering, charge in-game, never via the site.

Each stage with feature test (`tests/Feature/GuildTest.php` or files by area) and browser verification (desktop and mobile).
