# Database

This repository owns the Cities schema. The migrations in `database/migrations` are the exact definition; this
document explains what they do not show. See [Contributing](../CONTRIBUTING.md#migrations) before changing them.

## Overview

| Tables | Contents |
|---|---|
| `users`, `roles`, `permissions` | Dashboard accounts and their access |
| `players`, `player_past_usernames`, `player_settings` | Cities players |
| `account_links`, `account_link_codes` | Links between players and users |
| `player_prefixes`, `chat_colors`, `player_chat_colors` | Chat appearance |
| `countries`, `languages` | Reference data |
| `cities`, `regions` | Cities and the areas they consist of |
| `plots`, `plot_members` | Plots with their owner and members |
| `companies`, `company_employees`, `company_history` | Companies, who works there and who changed that |
| `plot_locks`, `plot_lock_members` | Locked blocks in plots and the members who may open them |
| `onboarding_states`, `onboarding_players` | Onboarding progress |
| `personal_bank_accounts`, `bank_transactions` | Money of players |
| `company_bank_accounts`, `company_bank_transactions` | Money of companies |
| `bank_cards` | Cards the bank issued |
| `pin_consoles` | Blocks in plots of companies where players pay with their card |
| `company_products`, `company_stock_changes` | What companies sell, with the stock and its history |
| `company_sales`, `company_sale_items` | Sales of companies and the payment for each |
| `company_earnings`, `company_payouts` | Salaries and tips, and the weeks that are paid |
| `wholesale_orders`, `wholesale_order_items` | Orders of companies at wholesalers |
| `company_notifications` | What the owner and managers of a company should know |
| `item_groups`, `item_group_items` | Lists to add many products to a company at once |
| `item_categories`, `items`, `player_grants` | Item catalog and items a player can claim |
| `given_items` | Catalog items that staff gave to players |
| `placed_items` | Catalog items that players placed in the world |
| `teleport_points`, `teleporters` | Places where players can arrive, and the pressure plates that take them there |
| `elevator_floors` | The floors that elevators stop at |
| `secret_signs` | The hidden signs that give EXP for the Cities level |
| `transport_destinations`, `boarding_areas`, `ticket_npcs`, `ticket_npc_destinations` | Destinations with a timetable, the areas where players board, the NPCs with the tickets, and what each NPC offers |
| `player_profession_states`, `player_progressions`, `player_progression_upgrades` | Professions of players, with their experience and upgrades |
| `level_goals`, `player_level_goals`, `player_counters` | The goals of the Cities level, and what each player reached and did for them |
| `level_colors` | The color of the number of a Cities level, from which level on |
| `mines`, `mine_ores` | Public mines and the blocks that players can mine in them |
| `mine_statistics`, `mine_item_statistics`, `progression_statistics` | How busy the mines are and how fast players level |
| `trader_npcs`, `resource_prices`, `resource_sales` | The NPCs that buy resources, what they pay, and what players sold |
| `player_inventories`, `player_inventory_owners` | Stored inventories |
| `fridges`, `fridge_items`, `fridge_interaction_anchors` | Cold storage |
| `game_clock` | Shared game time |
| `audit_logs` | Changes by staff in the game and on the Dashboard |

## Players

- `onboarding_players.player_uuid` has no foreign key to `players`, because onboarding starts before the Cities player
  exists. Completed rows are kept.
- `player_settings` has one column per setting. A player without a row uses the column defaults.
- Unlinking an account deletes its row in `account_links`.
- `account_link_codes` holds at most one code per player. The database clock decides when it expires.

## Cities and regions

- A city has no borders of its own. It consists of its regions.
- A region is a box of blocks in one world. Both corners belong to it.
- Regions in the same world never overlap. The database cannot check this, so take the database lock `cities_regions`
  before checking for an overlap and adding or moving a region, as the Cities plugin does.
- Every distinct map needs its own world name on the whole network, because `world` has no server name.
- A country with cities and a city with regions cannot be deleted.

## Plots

- A plot is a box of blocks in one world, and both corners belong to it. It lies completely inside one region, which
  also decides its city and country.
- Plots in the same world never overlap. Take the database lock `cities_regions` before checking this and adding or
  moving a plot, because the database cannot check it.
- `code` identifies a plot for players and staff, such as `AMS-001`. It is always in upper case.
- The owner is `owner_player_uuid` or `owner_company_id`, never both. The database does not check this, so always write
  both columns together. A player who owns the plot never has a row in `plot_members`. A plot without an owner can have members.
- The five `teleport_*` columns are all filled in or all empty.
- A region with plots and a plot with fridges or placed items cannot be deleted.
- A lock in `plot_locks` belongs to one block. A door or double chest has one lock, on the block with the lowest
  coordinates. Only the owner and the players in `plot_lock_members` can open it.
- Only members of the plot can be in `plot_lock_members`. A player who is removed from `plot_members` is removed from
  its locks as well. The database does both, through the foreign keys with `plot_id`.

## Companies

- `coc_number` is the CoC number. It has eight digits and never changes.
- `name` is unique, also among closed companies.
- The owner is `owner_player_uuid` and never has a row in `company_employees`.
- Companies are closed with `closed_at` instead of deleted. A closed company has no employees, no plots
  and no money.
- Every change adds a row to `company_history` in the same transaction. Never change or remove those rows. An empty
  `actor_player_uuid` means the console, or a player who was removed.
- Owners cannot hire or fire. Players with that job do, such as the municipality.
- `card_issued` records who gave a CoC card to whom. The card proves nothing by itself: Cities checks
  `companies` and `company_employees`, so a card stops
  working when the player is no longer the owner or a manager.

## Money

- A player can have several `checking` and `savings` accounts. `name` is optional and unique per player.
- A company has an account named `Main`, made together with the company, and can have more. Names are unique per company.
- Every balance change needs a row in `bank_transactions` or `company_bank_transactions`, in the same database
  transaction. Never edit a balance directly; correct it with such a row. A correction by staff is a transfer with
  `data.correction` and a key that starts with `correction:`.
- Balances are unsigned, so the database refuses to spend money that is not there.
- `company_bank_transactions.player_uuid` is the player who used the account.
- `idempotency_key` is unique per account, so the same transaction cannot be stored twice.
- `bank_cards` only records who issued a card to whom. The card from the starter package is not in it. A row belongs to
  a personal account or to a company, never to both. It does not give access: the plugin checks the player who uses the
  card.
- A payment with a card adds a `payment` row for the customer and a `payment_received` row for the company, in one
  database transaction and with the same `idempotency_key`. `data.pin_console_id` is the console.
- A row in `pin_consoles` only works while its plot belongs to the same company. It is removed together with the plot.
- Cash is an item in an inventory and has no account. The notes and coins are in `items`, and `data.cash.cents` is their
  value. Never change the value of an existing note or coin; the items that players already have keep the old one.

## Shops

Only the Dashboard uses these tables. The stock is administrative: no items move in the game.

- Lock the row in `companies` before changing products, stock or sales, as the actions in `app/Actions/Shop` do.
- Staff choose the products and `base_price`. The owner and managers choose `price` and the limits of the stock.
- `company_sales.customer_player_uuid` is the player who buys. It is empty for sales from before the column existed.
- `company_products.stock` never changes without a row in `company_stock_changes`. Those rows are never changed or removed.
- `company_sale_items.price` is the price at the time of the sale.
- A sale takes its items from the stock at once, and gives them back when it is cancelled.
- A sale is open until `paid_at` or `cancelled_at` is set. `company_bank_transaction_id` is the PIN payment. It is unique,
  so one payment never pays for two sales. It can be higher than `total`.
- Cities stores who paid in `company_bank_transactions.data`, as `customer_player_uuid`. `player_uuid` is the employee who
  asked for the payment.
- A company gets a copy of an item group, so later changes of the group do not reach it.

## Salaries and tips

The Dashboard fills `company_earnings` and `company_payouts`. Cities only reads `company_earnings`, because a company with
unpaid earnings cannot be closed.

- A row in `company_earnings` is made when a sale is paid. Its amount never changes, also not with another percentage.
- `week_start` is the Monday of the week in Dutch time.
- `company_employees.salary_percentage` is empty when `companies.salary_percentage` counts.
- `company_payouts` has one row per person and week. The money is a `transfer_out` on the first account of the company and a
  `transfer_in` on the oldest checking account of the player, both with the key `salary:{company}:{week}:{player}`.
- `company_sales.after_transaction_id` is the last transaction of the company when the sale was made. Only a newer payment
  can pay for the sale, so an old payment never becomes a tip.

## Wholesale and notifications

The Dashboard fills these tables. Cities only reads `wholesale_orders`, because a company with open orders cannot be closed.

- Lock both companies before changing an order, the one with the lowest ID first. Cities uses the same order.
- An order is open until `delivered_at` or `cancelled_at` is set. **The money of an open order is in no account.** `total` says
  how much it is.
- The first account of the buyer gets a `payment` when ordering and a `refund` when it is cancelled. The first account of the
  wholesaler gets a `transfer_in` when the items are handed over. The keys are `order:{id}:payment`, `order:{id}:refund` and
  `order:{id}:delivery`.
- `company_products.max_per_order` only counts for a wholesaler. Empty means no limit.
- `company_notifications` has one row per product at most, with `item_id`.

## Items and grants

- `items.internal_id` and `item_categories.internal_key` never change after creation.
- `items.data` holds the properties of the item type, such as how fast food spoils. The optional `item_model` is a model
  from the resource pack. The personal card, the company card and the CoC card each have
  their own.
- `player_grants` holds items a player can claim. `claimed_at` is empty until then, and `idempotency_key` prevents a
  second grant. Grants by staff have a key that starts with `staff:`. A grant that staff take back is deleted.
- `given_items` only records who gave which item to whom. An item in it cannot be deleted; set `enabled` to false instead.
- The optional `placement` in `items.data` lets players place the item. `area` is `street` or `plot`, `width` is 1 to 5
  blocks and `height` is in blocks.
- `placed_items` holds what stands in the world. Cities writes it together with the inventory of the player, so do not
  change it by hand. `item_data` is written by Paper. Without a `plot_id`, the item stands on the street.
- Cities servers keep the catalog in memory. The Dashboard sends `ITEMS_CHANGED` after a change. After a change by hand, run
  `/items reload` in the game.
- `items.data` must be a JSON object, so write `{}` and not `[]` when it is empty.
- `ItemCatalogSeeder` and `MiningSeeder` only add the items that are missing. They keep items that staff changed.
- `config/cities.php` records the agreed starter package: a EUR checking account with 5000.00, one credit card and 32
  pieces of starter food.

## Teleporters

- `teleport_points.server_name` is the name of the server in Velocity. Cities fills it in with its own `server-name`.
- `teleporters` holds the block of the pressure plate. One point can have many teleporters.
- A point with teleporters or transport destinations cannot be deleted.
- Cities servers keep both tables in memory. Change them with `/teleporter` in the game.

## Elevators

- Every row of `elevator_floors` is the floor of an elevator on one level, one block high. Both corners belong to it.
- Floors are not linked to each other. Players travel to the nearest floor straight above or below them.
- Floors never overlap. Any program that adds one must take the database lock `cities_regions` first.
- Cities servers keep the table in memory. Change it with `/elevator` in the game.

## Transport

- `transport_destinations` leave every `interval_minutes`, counted from `first_minute` after midnight. The first is 1 to
  1440 and the second is less than the first. This is the real time in the time zone of `game_clock`.
- `type` is `bus`, `train`, `metro`, `tram`, `plane` or `boat`. Cities uses it in the countdown.
- `color` is the name of a Minecraft color or `#rrggbb`, and `icon_material` a Bukkit material.
- `boarding_areas` belong to one destination and are removed with it. Both corners belong to the area. Areas of different
  destinations can overlap.
- `ticket_npcs` sell the tickets of every destination that leaves from their server. `skin_value` and `skin_signature`
  come from Mojang and are only valid together.
- `ticket_npc_destinations` limits an NPC to the destinations that staff chose. An NPC without rows offers all of them,
  also after its last chosen destination is removed.
- Tickets are not stored. Everything about a ticket is on the item itself.
- Cities servers keep the tables in memory. Change them with `/transport` in the game.

## Professions

- `player_profession_states` holds the chosen profession and the daily bonus of a player.
- `player_progressions` holds the experience per profession, with two decimals. Cities calculates the level from it.
- `player_progression_upgrades` holds the rank of each upgrade a player bought. Cities defines the upgrades and their
  effects, and `progression_upgrades` their prices.
- `progression_settings` has one row with the rules for everyone. `available_professions` are the professions that players
  can choose, and `depleted_block` is what a mine shows on an empty place.
- `progression_upgrades` holds the required level, the points per rank and the percentage per rank of each upgrade.
- `level_prefixes` holds the prefixes that players get at a level, and `gem_items` the items that Gem Finder can give.
- Cities refuses to start without these settings. `ProgressionSettingsSeeder` adds them once and never changes them again:
  `php artisan db:seed --class=ProgressionSettingsSeeder`.
- Staff change them on `/admin/progression`. Cities keeps them in memory and loads them again after
  `PROGRESSION_SETTINGS_CHANGED`.
- An item with a `tool` object in `items.data` is a tool. `profession` and `required_level` decide who can use it and
  `speed` how fast it works. With `level_reward`, players receive it once as a grant when they reach that level.

## Cities level

- `players.level` is the Cities level: the total EXP of a player divided by 100. Cities stores it, so do not change it by
  hand. `CitiesLevel` calculates it from `player_level_goals` like `PlayerLevel` in Cities, so change them together.
- `level_goals` holds the goals, with the EXP that every player gets once. `type` is a value of `LevelGoalType` and
  `target` is what the player needs, such as 500 mined blocks.
- `player_level_goals` holds the goals that a player reached, such as `blocks_mined:500`, with the EXP of that moment.
  Changing or removing a goal therefore never takes a level away. EXP from staff is a row that starts with `staff:`.
- Goals of the types `region_discovered`, `city_completed` and `secret_found` give their EXP for every region, city or
  sign. They have one row, with 1 as the target. What a player found is a row in `player_level_goals` too, such as
  `region_discovered:centre` with the name of the region, `city_completed:amsterdam` or `secret_found:7` with the id of
  the sign.
- `regions.is_discoverable` is off for a region that gives no EXP and is not needed to complete its city. Change it with
  `/region discovery` in the game.
- `secret_signs` holds where the hidden signs are. Change it with `/secret` in the game.
- The types `first_house` up to `first_sale` also have one row, with 1 as the target. Cities finds out in the database
  whether a player did this, for example with a plot of the type `house`, so a link made here counts within seconds.
- `player_counters` holds what Cities counts for the goals: mined blocks, walked blocks, journeys, PIN payments, recycled
  items and days played. They count since Cities started counting them. `hours_played` uses `players.playtime`.
- `players.last_played_on` is the last day that Cities counted in `days_played`, so a day counts once on all servers
  together.
- `LevelGoalSeeder` only adds goals for a type that has none, so a goal that staff removed does not come back:
  `php artisan db:seed --class=LevelGoalSeeder`.
- `level_colors` holds the color that the number of a level has from that level on, in chat and on the scoreboard. Players
  do not choose it, so rows of type `level` in `player_chat_colors` are no longer used. Deleting a chat color also removes
  it here, and the color before it then goes on. `LevelColorSeeder` only adds the first ones to an empty table:
  `php artisan db:seed --class=LevelColorSeeder`.
- Cities keeps the goals and colors in memory and reads them again every minute.

## Mines

- `mines` holds the public mines. `blocks` are the blocks that come back in the mine, written like a WorldEdit pattern,
  such as `80%stone,20%coal_ore`.
- `mine_ores` holds the blocks that players can mine in every mine, with the item, experience and required level.
- `mine_statistics` holds per mine and hour how long players mined, the most players at once, the mined blocks and ores,
  and how many of the checked blocks were empty. `mine_item_statistics` holds the items that came out, and
  `progression_statistics` the time, blocks and experience per level. Hours are in UTC and nothing is stored per player.
- `MiningSeeder` adds the resources and pickaxes that are missing. It only adds the ores when there are none, so an ore
  that staff removed does not come back: `php artisan db:seed --class=MiningSeeder`.
- Staff change mines and ores on `/admin/mines` and `/admin/ores`, and create mines with `/mine create` in the game.
  Cities servers keep both tables in memory and load them again after `MINES_CHANGED`.

## Traders

- `trader_npcs` buy resources from players. `skin_value` and `skin_signature` come from Mojang and are only valid
  together.
- `resource_prices` holds what every trader pays for one item, in cents. An item without a price cannot be sold.
- `resource_sales` holds every sale, with the price of that moment. Cities writes it together with the inventory of the
  player, so do not change it by hand. An item in it cannot be deleted; set `enabled` to false instead.
- `ResourcePriceSeeder` adds the first prices, only for items that exist. It does nothing when there already are prices, so
  a price that staff removed does not come back: `php artisan db:seed --class=ResourcePriceSeeder`.
- Cities servers keep the traders and prices in memory. Change traders with `/trader` in the game and prices on
  `/admin/sell-prices`.

## Inventories

- `player_inventories` stores one complete inventory per player. `revision` prevents an outdated server from
  overwriting a newer one.
- `payload_version` is the format of `data`. Do not change it by hand: a plugin refuses a version it does not know.
- `player_inventory_owners` records which server session currently owns an inventory, and until when.

## Fridges

- `refrigerator_rows` and `freezer_rows` count the rows of the menu, from 1 to 6. The plugin uses the last row for
  controls and stores items in the rows before it.
- `fridge_items.item_data` is written by Paper. The Dashboard does not read it.
- `fridge_interaction_anchors` holds the locations where players can open the fridge.
- A fridge with an `owner_plot_id` can be opened by the owner and members of that plot. Without one, only
  `owner_player_uuid` can open it.

## Audit log

- `audit_logs` records who changed what. Add a row in the same transaction as the change, and never change or remove one.
- `action` starts with the type of the subject, such as `plot.owner_set`. The game uses the actions in `AuditAction` of
  the Cities plugin.
- `subject` is a readable name, such as the code of a plot, and stays after the subject is removed. An elevator floor or
  teleporter has no name, so its place is used.
- `player_uuid` is the player the change was about.
- After an update, `before` and `after` hold only the columns that changed. A new row has no `before`, a removed one no `after`.
- Without `actor_player_uuid` and `actor_user_uuid`, it was the console or someone who was removed.
- These actions have their own table and are not in it: changes of companies in `company_history`, given items in
  `given_items`, issued cards in `bank_cards`, and who opened a bank account in the account itself.

## Game clock

`game_clock` has one row with a real time, the matching game time and a speed. Every server calculates the current
game time from it, so the row only changes when an administrator changes the clock. Raise `version` with every change.
