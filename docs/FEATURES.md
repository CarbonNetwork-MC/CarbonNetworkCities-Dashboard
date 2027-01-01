# Features

## Accounts

Users can register, log in, log out, reset their password and change their profile. They do not have to verify their
email address yet. Set `AUTH_REGISTRATION_ENABLED=false` to close registration.

| Action | Limit |
|---|---|
| Failed logins | 5 per minute per account and IP address, and 30 per minute per IP address |
| Registration and password reset together | 6 per minute per IP address |
| Linking and profile changes together | 6 per minute per user |

## Roles and permissions

A new user has no permissions. The role `Superadmin` passes every permission check. Give it to the first registered user
with:

```sh
php artisan users:make-superadmin user@example.com
```

Permissions are listed in `app/Enums/DashboardPermission.php` and roles in `app/Enums/DashboardRole.php`. After
changing them, run `php artisan db:seed --class=RolesAndPermissionsSeeder`. This keeps existing assignments. A new
permission also needs a text in `permissions` of `lang/en/dashboard.php` and `lang/nl/dashboard.php`.

### Managing users and roles

Other roles are made on the Dashboard. A role is a name with a set of permissions, and users only get permissions with a
role. A permission that was given directly before keeps working and can be removed.

- Staff can only give or take permissions that they have themselves.
- Staff cannot change a user or role with more permissions than they have.
- Nobody can change their own account or roles on these pages. Except for a Superadmin, nobody can change a role that they
  have.
- Only a Superadmin can give or take the role Superadmin. The role itself cannot be changed. Because nobody can change
  themselves, one Superadmin always remains.
- `StaffAuthority` checks these rules with the current rights of the staff member, and runs one change at a time. Use it for
  every change of users or roles.
- Staff cannot change the name, email address or password of someone else. Whoever controls the email address can take over
  the account. They can send a link to choose a new password.
- Deleting a user also deletes the link and roles, and logs the user out. The player in Cities stays.
- Every change is recorded in the audit log with the name of the user, never the email address.

## Account linking

A player and a user can each have one link.

1. `/account link` in Cities shows a temporary code. The database only stores its SHA-256 hash.
2. The user enters the code on `/link`. The Dashboard creates the link and deletes the code.
3. `/account status` shows the new link in Cities.

A new code replaces the previous one. Cities decides how long a code is valid. A failed attempt does not use up the
code. Both the Dashboard and `/account unlink` in Cities can remove the link.

Both applications must calculate the hash in the same way: `AccountLinkCode::hash()` here and `LinkCode.hash()` in
Cities.

## Player overview

Players with a linked account see their own data. Only Cities changes it, except for the products, sales,
salaries and orders of a company. These are Livewire pages, and most of them refresh every 10 seconds while they are open.

| Page | Shows |
|---|---|
| `/dashboard` | The player, with playtime, country, language, selected prefix, active profession and bank accounts |
| `/progression` | Every profession with its level, EXP, upgrades, free points and next reward, and what the player sold to traders |
| `/accounts` | The personal bank accounts |
| `/accounts/{number}` | The balance and all transactions, with a filter for incoming and outgoing |
| `/companies` | The open companies the player owns or works at |
| `/companies/apply` | Apply for a company, follow the application, and pay when it is approved |
| `/companies/{id}` | The stock, the last seven days, who works there, the CoC number and the own role. The owner and managers also see notifications, amounts, bank accounts and PIN consoles |
| `/companies/{id}/accounts/{number}` | For the owner and managers: the balance and all transactions of a company account |
| `/companies/{id}/holding` | For the owner and manager of a holding: all its companies together. The owner adds and removes companies |
| `/companies/{id}/products` | What the company sells, with the price and stock |
| `/companies/{id}/products/{id}` | For the owner and managers: change the price, the limits and the stock, and see its history |
| `/companies/{id}/stock` | For the owner and managers: count the stock of all products at once |
| `/companies/{id}/orders` | For the owner and managers: what the company orders at wholesalers |
| `/companies/{id}/orders/create` | For the owner and managers: compare wholesalers and order |
| `/companies/{id}/orders/{id}` | An order, for the company that buys and for the wholesaler |
| `/companies/{id}/deliveries` | For everyone who works at a wholesaler: what others order there |
| `/companies/{id}/salaries` | For the owner and managers: what everyone earned per week, to pay it. Employees see what they earned themselves |
| `/companies/{id}/settings` | For the owner and managers: the percentages for salaries and who gets the tips |
| `/companies/{id}/sales` | All sales for the owner and managers, and the own sales for employees |
| `/companies/{id}/sales/create` | A new sale |
| `/companies/{id}/sales/{id}` | A sale, to link its payment or cancel it |

- Every query starts at the linked player. The account of someone else gives the same 404 as one that does not exist.
- An open page checks the login, the session and the link again at every refresh. `AppServiceProvider` adds the middleware
  that Livewire does not repeat by itself.
- Staff see only their own player here as well.
- The role in a company is checked at every refresh, so someone who is fired loses the page at once.
- Playtime and balances are the values that Cities saved last. Times are shown as stored, in the time zone of the
  database server.
- `BankTransactionType::outgoing()` and `AtmHistoryMenu` in Cities have the same list, so change both together.

## Shops

Staff decide what a company sells and the advised price. The owner and managers choose their own price, keep the stock and
set the limits for a warning. The actions are in `app/Actions/Shop`.

1. Someone who works at the company fills in the customer and chooses the products and quantities. The
   server calculates the total and takes the items from the stock.
2. They copy the `/pin set` command from the page of the sale and use it at the PIN console, and the customer pays in Cities.
3. They link the payment to the sale. A sale that is not paid can be cancelled, and the items go back to the stock.

- Employees only see their own sales. They can only use payments that they asked for in the game and that the customer of
  the sale made. The owner and managers can use every payment, and see it when someone else paid.
- The last seven days only count paid sales, without what a customer paid extra. Employees see no amounts there.
- Counting the stock saves nothing when the stock of a product changed while the form was open.
- A payment can be higher than the total, but never lower, and pays for one sale only.
- Cash, bank cards and the CoC card cannot be products, with the same rule as for grants.
- The Dashboard does not give items to the customer. The seller hands them over in the game.

## Salaries and tips

People who work at a company earn a percentage of their own sales. It starts at 15% and can differ per person. What a
customer pays above the total is a tip, for the seller or shared by everyone who works there. The actions are in
`app/Actions/Salaries`.

- The salary and tip are stored when the sale is paid. New settings only count for sales that are paid later.
- The owner earns nothing, and neither does someone who left before the sale was paid. That money stays with the company.
- A week runs from Monday to Sunday in Dutch time. The owner or a manager pays it when it is over, for one person or
  everyone at once. The money goes from Main to the oldest checking account. When something is wrong, nobody is paid.
- Someone who left is still paid for what they earned.
- Managers cannot change their own percentage. When they change the one of the company, they keep what they had.
- A company with unpaid salaries or tips cannot be closed, on the Dashboard and in Cities.

## Progression

Staff with `progression.manage` change the mines, ores, sell prices and rules of professions on the pages below. They
also change the progression of a player on `/admin/players/{id}`. The actions are in `app/Actions/Progression`.

| Page | Staff can |
|---|---|
| `/admin/mines` | Change the blocks and borders of a mine, or delete it |
| `/admin/ores` | Choose which blocks can be mined, what they give and from which level |
| `/admin/sell-prices` | Set what traders pay, and see where traders stand |
| `/admin/progression` | Change levels, the daily bonus, points, prices, upgrades, prefixes, gems and how mines work |

- Mines are created and traders are placed in the game, where staff can see the place.
- An ore that a mine uses cannot be removed. The empty block of the mines can never be an ore.
- The highest level cannot be lower than what an ore, upgrade or prefix needs.
- A change of the rules works for all players at once. Levels and points are calculated from the EXP, so another EXP factor
  also changes the level of existing players. Nobody loses upgrades, prefixes or tools by a change of the rules.
- `ProgressionSettingsRepository` in Cities refuses values outside its limits and then keeps the old rules. The page has the
  same limits, so change both together.
- Staff can give or take EXP, reset upgrades and choose the active profession of a player, also while the player is online.
  This is free for the player. Cities adds what the player gained since the last save, so nothing is lost.
- Upgrades are reset when a player loses EXP and spent more points than are left. Rewards stay.
- `ProgressionRules` calculates levels and points like `LevelCurve` and `SkillTree` in Cities, so change them together.
- `resources/data/blocks.json` holds the blocks. `scripts/update-materials.ps1` writes it with the other materials.

## Item catalog

Staff with `items.manage` create and change items on `/admin/items`. The actions are in `app/Actions/Items`. Every Cities
server loads the catalog again after a change. The Dashboard must check everything that Cities checks: a server does not start
with a mistake in food, tools or cash.

- An item is regular, food or a tool. The kind and the ID never change. Cards and cash need code in Cities, so staff can only
  change their look and category.
- Items cannot be deleted, because players can have them in their inventory. They can be turned off, except cards, cash, the
  starter items, items from the mines, gems and the spoiled version of food. `ItemUsage` has these rules.
- Names and lore can only have the colors and styles in `MiniMessage`, so the preview is correct.
- `resources/data/materials.json` holds the materials. After an update of Paper, run `scripts/update-materials.ps1` with the
  jar of the Paper API. It needs `javap` from a JDK.
- `item_model` is only checked on how it is written. The Dashboard does not know the resource pack.
- Deleting a category moves its items to another one.

## Types of companies and applications

Every company has a type. It decides which items staff can add as a product, which plots are suitable, what registering
costs and whether players can apply for it. A type also has a function: regular, wholesaler, municipality, bank,
Chamber of Commerce or holding. Players can only apply for a regular company or a holding. A country has at most one
municipality and one Chamber of Commerce. `CompanyTypesSeeder` adds the standard types and keeps the ones that exist.

1. A player chooses a type, one of their own plots and a name, and explains the plan. They have one open application at
   most and can withdraw it.
2. Someone with `companies.applications` approves or rejects it. Rejecting needs a reason, which the player sees.
3. The player pays the fee from an own account. The plot, name and balance are checked again. In the same transaction the
   company gets its CoC number, its Main account and the plot.

- The fee goes to Main of the municipality in the country of the plot. Without a municipality, the money disappears.
- The fee is the one from the moment of the application, also when staff change it later.
- The country comes from the plot and stays the same when the company moves.
- A company from before there were types keeps working without one and can sell everything. Staff choose its type and
  country on `/admin/companies/{id}`.
- Products that a company already has stay when they do not fit its type. Staff see a warning.
- The actions are in `app/Actions/Companies`.

## Holdings

An owner can combine companies in a holding, which is a company of the type `HOLDING`. It is registered like any other
company, on an `office` plot, which is its headquarters. `ChangeHolding` has the rules, and Cities has the same ones.

- The owner needs at least two other companies. Only regular companies and wholesalers count, in every country. This is
  checked when they apply, and again when they pay.
- The owner of the holding is the CEO. Only the CEO adds and removes companies on `/companies/{id}/holding`, and only
  their own.
- A manager of the holding is a CFO, who is a manager in every company of the holding, on the Dashboard and in Cities. They
  are not an employee there, so they earn no salary or tips. Employees of the holding get no access.
- `Company::roleOf()` and `Company::managers()` decide this. Do not read the roles from `employees` directly.
- A company leaves the holding when it gets another owner, closes, or gets a type that cannot be in one. When the holding
  gets another owner or closes, all companies leave it.
- A holding has bank accounts and employees, but sells nothing. A company cannot become a holding later, or the other way
  around.
- The overview counts an order between two companies of the holding once.

## Wholesale

A wholesaler is a company of the type `WHOLESALE`, which staff with `companies.manage` choose. There can be many,
each with its own products, prices, stock and highest quantity per order. The actions are in `app/Actions/Wholesale`.

1. The owner or a manager compares the wholesalers and orders. They only see products that their own company sells too. One
   form makes one order per wholesaler, or none at all when something is wrong.
2. The items leave the stock of the wholesaler and the money leaves Main at once.
3. Someone at the wholesaler prepares the order and marks it as ready.
4. The owner or a manager of the buyer collects it. The employee checks the CoC card and gives the items in the game, and
   chooses who collects on the Dashboard. The stock of the buyer goes up and the wholesaler gets the money.

- The buyer can cancel until the order is ready, and the wholesaler until it is handed over. Only the owner and managers can
  cancel. The money and the items go back.
- An order keeps its prices. When the total changed since the page was opened, nothing is ordered.
- A company that stops as a wholesaler gets no new orders, but can finish the open ones.
- A company with open orders cannot be closed, on the Dashboard and in Cities. A product in an open order cannot be removed.
- Nobody earns a salary with an order, except who brings it to the buyer.

### Delivery to the buyer

A wholesaler can bring an order to a plot of the buyer. This also works for an order from another country, which the receiver
then brings.

1. A wholesaler sets its delivery costs on `/companies/{id}/settings`. Without an amount it does not deliver.
2. The buyer chooses one of its own plots in the country of the company that brings the order, and pays the costs at once.
3. When the order is ready or has arrived, someone who works there takes it. They see the code and region of the plot. Nobody
   can cancel the order after this.
4. The driver gives the items in the game, and chooses on the Dashboard who accepts the order. That can be everyone who works
   at the buyer. The Dashboard does not check where the players are.
5. The company gets the delivery costs, and owes all of it to the driver as part of the salary of that week. When the owner or
   the CFO of the holding drives, the money stays in the company.

- The driver, the owner and managers can stop the ride. The order then waits for another driver.
- Changing the delivery costs does not change existing orders. Without delivery, the order works as before.

### Trade between countries

Staff choose the countries that an item comes from on its page. Without a choice it comes from everywhere, and nothing changes.

- Staff can only give a wholesaler products that come from its own country. Products that it already has stay, with a warning.
- Only a wholesaler in one of those countries can add stock of the item by hand. Every other company gets more by ordering it,
  and can only lower its stock. Stock that companies already have stays.
- A company orders at wholesalers in every country. The form shows the country of each offer.

For an order from another country, the buyer collects it there, or has it delivered to a wholesaler in its own country:

1. A wholesaler sets its receiving costs on `/companies/{id}/settings`. Without an amount it receives no orders.
2. The buyer pays the items and the receiving costs at once.
3. The wholesaler abroad sends the order and gets the money for the items. Nobody can cancel the order after this.
4. The order arrives after the days that staff set for the country of the receiver, in real time. Nothing runs at that moment;
   the page compares the date.
5. The receiver hands over the order with the CoC card, or brings it to the buyer, and gets the receiving costs.

The receiver must have a country, and so must both other companies. Changing the receiving costs or days does not change existing
orders.

## Notifications of companies

The owner and managers see notifications on the page of their company. One of them marks a notification as read for all of
them, and it disappears after seven days.

- A product has one notification when its stock is low, critical or sold out. It goes away when the stock is fine, and is new
  again when the stock gets worse.
- Orders give a notification to the wholesaler when they are placed, to the buyer when they are ready, brought or handed over, and to
  the other company when they are cancelled.
- Staff with `companies.messages` can send a message from `/admin/companies/{id}`. It is in the audit log.

## Grants

A grant is an item that is ready for a player until they claim it with `/grants` in Cities. `/admin/grants` on the Dashboard
shows them with `grants.view`. Adding and removing also needs `grants.manage`.

- The player must have played on Cities before, but does not have to be online.
- Cash, bank cards and the CoC card cannot be granted. `Item::isGrantable()` and `ItemGiveService` in Cities have the
  same rule, so change both together.
- A grant holds at most 2304 items, which is a full inventory of stacks of 64. The Dashboard does not know the stack size of
  an item, so a large grant of an item with smaller stacks may not fit. Remove it and add a smaller one.
- Only unclaimed grants can be removed. This includes items from the onboarding.
- Every change is recorded in the audit log.
- A player who is online in Cities is told at once, others at the next join. This needs the
  [connection with Cities](#connection-with-cities).

## Connection with Cities

After some changes, the Dashboard sends a message to the Cities servers through Redis. It holds the type of the change and
an ID, and Cities reads the rest from the database.

| Type | Sent after |
|---|---|
| `GRANT_ADDED` | Staff added a grant |
| `PLAYER_CHANGED` | Staff changed the country, language, prefixes, chat colors or progression of a player. The ID is the UUID of the player |
| `REGIONS_CHANGED` | Staff changed a city or region. Cities loads all of them again |
| `PLOTS_CHANGED` | Staff changed a plot, its owner or its members. Cities loads all plots again |
| `COMPANIES_CHANGED` | Staff changed a company, its owner, employees or type, a player registered one, or staff changed a type. Cities loads all companies, types and plots again |
| `APPLICATION_REVIEWED` | The municipality approved or rejected an application. Cities tells the player when they are online |
| `PIN_CONSOLES_CHANGED` | Staff turned a PIN console on or off. Cities loads all of them again, since 0.24.4 |
| `LISTS_CHANGED` | Staff changed a chat color or country. Cities loads all lists again |
| `MINES_CHANGED` | Staff changed a mine or ore. Cities loads all of them again, since 0.25.0 |
| `TRADERS_CHANGED` | Staff changed a sell price. Cities loads all prices again, since 0.25.0 |
| `PROGRESSION_SETTINGS_CHANGED` | Staff changed the rules of professions. Cities loads all of them again, since 0.25.0 |
| `ITEMS_CHANGED` | Staff changed an item or category. Cities loads the whole catalog again |

- `CitiesEvents` sends the message after the page is sent. Use it only after the database transaction.
- Without `CITIES_SYNC_STREAM`, nothing is sent. When Redis does not answer, the change is still saved and the error is
  in the log.
- The settings are in [Deployment](DEPLOYMENT.md#redis).

## Languages

The Dashboard is available in English and Dutch. A guest's choice is kept in the session and a user's choice in their
account. To add a language, create its folder in `lang/` and add it to `APP_AVAILABLE_LOCALES`.

This language is separate from the language of the player in Cities.

## Pages for staff

Pages for staff have their own sidebar and an address that starts with `/admin`. The menu item "Administration" is only
visible to users who may open at least one of these pages, and opens the first one. Every page needs its own permission
and a linked player. `app/Support/AdminMenu.php` lists the pages in the sidebar, in groups that open and close. A group
with one page for the user is shown as just that page.

| Page | Permission | Shows |
|---|---|---|
| `/admin/users` | `users.view`, `users.manage` to change them, and `roles.manage` to give roles | Users with their player, roles and permissions |
| `/admin/roles` | `roles.manage` | Roles with their permissions |
| `/admin/players` | `players.view`, `players.manage` to change them, and `progression.manage` to change their progression | Players with their country, language, prefixes, chat colors, plots and progression |
| `/admin/grants` | `grants.view`, and `grants.manage` to change them | Items that are ready for a player to claim |
| `/admin/cities` | `regions.manage` | Cities |
| `/admin/regions` | `regions.manage` | Regions |
| `/admin/plots` | `plots.view`, and `plots.manage` to change them | Plots with their owner, members and locks |
| `/admin/companies` | `companies.view`, `companies.manage` to register, close and give them away and to change their type and country, and `companies.employees` to change who works there | Companies with their employees, plots and latest changes |
| `/admin/applications` | `companies.applications` | Applications of players for a company, to approve or reject them |
| `/admin/company-types` | `companies.types` | The types of companies, with what they sell, their plots and the fee |
| `/admin/companies/{id}/products` | `companies.view`, and `companies.products` to change them | What a company sells |
| `/admin/item-groups` | `companies.products` | Lists to add many products to a company at once |
| `/admin/items` | `items.manage` | The item catalog of Cities |
| `/admin/item-categories` | `items.manage` | The groups in the `/items` menu of Cities |
| `/admin/accounts` | `accounts.view`, `accounts.open` to open them, and `accounts.correct` to correct a balance | Personal and company accounts with their transactions |
| `/admin/consoles` | `pin_consoles.manage` | PIN consoles, to turn them on and off |
| `/admin/mines`, `/admin/ores`, `/admin/sell-prices`, `/admin/progression` | `progression.manage` | The mines, ores, sell prices and rules of [professions](#progression) |
| `/admin/colors` | `lists.manage` | Chat colors |
| `/admin/countries` | `lists.manage` | Countries |
| `/admin/languages` | `lists.manage` | Languages |
| `/admin/logs` | `logs.view` | What staff did |

The logs page has a tab for the audit log, given items, companies and bank cards. Nothing can be changed there. Users are
shown there by name, never with their email address. Transactions of players are not in it.

Staff give and take prefixes and chat colors, and the player chooses which one is active in Cities. The rules and the rows
in the audit log are the same as for `/modify`. A language can only be chosen when it is in `languages` in
`config/cities.php`, which must match `languages.supported` of Cities. The username, level and playtime cannot be changed.

Staff can add, change and delete chat colors and countries. The rows that the seeders add cannot be deleted, and the name of
those colors and the code of those countries are fixed. A deleted color is also taken from the players who have it. A
country can only be deleted when no player, city or onboarding uses it. Languages can only be viewed, because a new one needs
texts in the plugins. The onboarding only loads countries when it starts.

Staff can add cities, change the display name and country of a city, and change the display name, city and borders of a region. They
can change the name, type, borders, teleport point, owner and members of a plot. The rules are the same as in the game: only
an empty city, region or plot can be deleted, and the members stay when the owner changes. Regions and plots are created in
the game, where staff can see the borders. Internal names and plot codes are fixed, and locks are only shown. The actions
are in `app/Actions/World`.

New borders are refused when they overlap another region or plot, when a plot is not completely inside one region, or when a
fridge, placed item, lock or PIN console would be outside its plot. `AreaLock` takes the same database lock as Cities, so a
change in the game at the same moment cannot cause an overlap. The Dashboard does not know which worlds exist.

Companies follow the same rules as `/company` in the game: a name is never used twice, someone who leaves is also taken off
the plots of the company, and a company with plots, unpaid salaries, open orders or money cannot be closed. The permissions belong to jobs, such as the
municipality and the bank, so owners cannot hire or fire. These changes are in `company_history` instead of the audit log,
with the player of the user who made them. The actions are in `app/Actions/Companies` and `app/Actions/Bank`.

A player or company can have ten accounts. A balance is only corrected with a transaction. It needs a reason, which the
owner of the account sees, and is shown as a transfer. The audit log has the amount and the reason. Cards are issued and PIN
consoles are placed in the game.

Every page starts with `x-page-header`, a box with the title and links to the pages above it.

An action that is new in Cities shows its key, such as `plot.owner_set`, until it has a text in `logs.actions` of
`lang/en/dashboard.php` and `lang/nl/dashboard.php`.

## Health page

`/health` shows whether the countries, languages, chat colors, onboarding states and at least one user exist. It is
open to everyone and only shows `OK` or `NOT OK`. `/up` only checks that the application starts.
