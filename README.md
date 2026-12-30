# CarbonNetworkCities - Dashboard

The database includes an `onboarding_players` staging table used by the
onboarding server. It stores reconnect-safe progress and retains completed
rows. The `player_uuid` intentionally does not reference `players`, because an
onboarding row exists before the authoritative Cities player is created.

## Accounts, roles and permissions

Users can register, log in, log out and reset their password. The pages are in English and Dutch.

After an update, run:

```sh
npm ci
npm run build
php artisan db:seed --class=RolesAndPermissionsSeeder
```

The seeder is safe to run again, also in production. Its roles and permissions are listed in
`app/Enums/DashboardRole.php` and `app/Enums/DashboardPermission.php`.

A new user has no permissions. To create the first administrator, register the user and run:

```sh
php artisan users:make-superadmin user@example.com
```

A `Superadmin` passes every permission check. Protect a page with a permission, for example
`can:users.view`, and never with the role.

Settings in `.env`:

- `AUTH_REGISTRATION_ENABLED`: set to `false` to close registration.
- `APP_AVAILABLE_LOCALES`: the languages a user can choose. Each language needs a folder in `lang/`.
- `MAIL_*`: a working mail server. Password reset links are only written to the log with `MAIL_MAILER=log`.

Login allows 5 failed attempts per minute for one account and IP address, and 30 for one IP address.
Registration and password reset together allow 6 attempts per minute for one IP address. Linking and
profile changes together allow 6 per minute for one user. When the
Dashboard runs behind a proxy, configure trusted proxies in `bootstrap/app.php`. Otherwise all users
share the IP address of the proxy and block each other.

## Account, item, and starter-grant schema

The Cities data model includes:

- `personal_bank_accounts`, allowing multiple `checking` and `savings`
  accounts per player;
- an idempotent `bank_transactions` ledger with an explicit
  `opening_balance` type;
- `item_categories` and `items`, with immutable unique identifiers,
  configurable Bukkit materials, an enabled state, a definition version,
  type-specific JSON data, and optional player or dashboard creator provenance;
  and
- reusable `player_grants`, uniquely identified per player by their
  idempotency key and indexed for unclaimed-grant lookup.

`player_inventories` stores one versioned inventory envelope per player. Its
`revision` column is used for optimistic locking so a stale server cannot
overwrite a newer complete inventory snapshot.

`fridges` is the persistent cold-storage registry. It records a refrigerator,
freezer, or combined appliance independently of its decorative blocks, with
location, optional player or plot ownership, inventory format, optimistic
revision, and per-instance `refrigerator_rows` and `freezer_rows`. Both row
counts must be interpreted as Minecraft inventory rows (1–6); defaults are six
for refrigerators and three for freezers. These values describe total menu
height; the plugin reserves the final row for controls and persists item slots
from the preceding rows only. `fridge_items` stores opaque,
slot-addressed Paper item payloads per compartment. The dashboard does not
inspect those payloads. `fridge_interaction_anchors` reserves one or more
persisted hitbox locations for the C7G interaction-entity lifecycle.

The approved starter contract is configured in `config/cities.php`: one EUR
checking account with an opening balance of `5000.00`, one credit card bound to
the immutable personal-bank-account ID, and 32 `COOKED_BEEF` starter-food
items. Starter food has a Cities-time shelf life with normal, refrigerated, and
frozen decay rates. Its optional spoiled replacement is the reusable
`carbonnetwork:spoiled_food` catalog item. C5 seeds the reusable catalog definitions
only; the transactional creation of player-specific accounts, ledger entries,
and grants is integrated with final onboarding in C8.

## Account links

`account_links` holds the active links between players and Dashboard users. A player and a user can each have one
link. Unlinking deletes the row. Cities reads this table when a player joins, so run the migration before
starting Cities 0.6.0.

A player links their account in three steps:

1. `/account link` in Cities shows a code and stores its SHA-256 hash in `account_link_codes`.
2. The user enters the code on `/link`. The Dashboard creates the link and deletes the code.
3. `/account status` shows the new link in Cities.

A player has at most one code. A new code replaces the old one. Cities sets how long a code is valid. Both
applications calculate the hash in the same way: `AccountLinkCode::hash()` here and `LinkCode.hash()` in Cities.

A user without a linked player only sees the profile and the linking page. Put new pages in the `linked` route group.
Run the migration for `account_link_codes` before starting Cities 0.9.0.

## Player settings

`player_settings` holds one row per player and one column per setting. A player without a row uses the column
defaults. Add a column for each new setting. Cities reads this table when a player joins, so run the migration before
starting Cities 0.8.0.

## Professions and mines

`player_profession_states` holds the chosen profession and daily bonus of a player, and `player_progressions` the
experience per profession with two decimals. `mines` holds the public mines and the blocks that come back in each of them, written like a
WorldEdit pattern such as `80%stone,20%coal_ore`. `mine_ores` holds the blocks that can be mined in all of them, with the
item, experience and required level. Run the migrations before starting Cities 0.10.0.

`player_progression_upgrades` holds the rank of each upgrade a player bought. Cities defines the upgrades and their
prices. An item with a `tool` object in its data is a tool: `profession` and `required_level` decide who can use it,
`speed` how fast it works, and with `level_reward` players receive it once as a grant when they reach that level. Run the
migrations and `MiningSeeder` before starting Cities 0.11.0.

`mine_statistics` holds per mine and hour how long players mined, the most players at once, the mined blocks and ores,
and how many of the checked blocks were empty. `mine_item_statistics` holds the items that came out, and
`progression_statistics` the time, blocks and experience per level. Hours are in UTC and nothing is stored per player.
Run the migration before starting Cities 0.12.0.

`MiningSeeder` adds the resources, the pickaxes and a starting balance. It keeps settings that already exist, so it can run again:

```shell
php artisan db:seed --class=MiningSeeder
```

## Shared game clock

The singleton `game_clock` row is the authoritative definition used by every
Cities server. It stores paired real-time and game-time anchors, a decimal time
scale, an IANA time-zone identifier, and a monotonically increasing version.
Servers derive the current Cities time locally; the row is updated only when an
administrator changes the definition, not as time passes.
