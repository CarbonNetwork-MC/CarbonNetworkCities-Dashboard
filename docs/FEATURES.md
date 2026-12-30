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

A new user has no permissions. The only role is `Superadmin`, which passes every permission check. Give it to a
registered user with:

```sh
php artisan users:make-superadmin user@example.com
```

Permissions are listed in `app/Enums/DashboardPermission.php` and roles in `app/Enums/DashboardRole.php`. After
changing them, run `php artisan db:seed --class=RolesAndPermissionsSeeder`. This keeps existing assignments.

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

Players with a linked account see their own data, read-only. Only Cities changes it. These are Livewire pages, which
refresh every 10 seconds while they are open.

| Page | Shows |
|---|---|
| `/dashboard` | The player, with playtime, country, language, selected prefix and bank accounts |
| `/accounts` | The personal bank accounts |
| `/accounts/{number}` | The balance and all transactions, with a filter for incoming and outgoing |

- Every query starts at the linked player. The account of someone else gives the same 404 as one that does not exist.
- An open page checks the login, the session and the link again at every refresh. `AppServiceProvider` adds the middleware
  that Livewire does not repeat by itself.
- Staff see only their own player here as well. Company accounts are not shown.
- Playtime and balances are the values that Cities saved last. Times are shown as stored, in the time zone of the
  database server.
- `BankTransactionType::outgoing()` and `AtmHistoryMenu` in Cities have the same list, so change both together.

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
and a linked player. `app/Support/AdminMenu.php` lists the pages in the sidebar.

| Page | Permission | Shows |
|---|---|---|
| `/admin/grants` | `grants.view`, and `grants.manage` to change them | Items that are ready for a player to claim |
| `/admin/logs` | `logs.view` | What staff did |

The logs page has a tab for the audit log, given items, companies and bank cards. Nothing can be changed there. Users are
shown by name, never with their email address. Transactions of players are not in it.

Every page starts with `x-page-header`, a box with the title and links to the pages above it.

An action that is new in Cities shows its key, such as `plot.owner_set`, until it has a text in `logs.actions` of
`lang/en/dashboard.php` and `lang/nl/dashboard.php`.

## Health page

`/health` shows whether the countries, languages, chat colors, onboarding states and at least one user exist. It is
open to everyone and only shows `OK` or `NOT OK`. `/up` only checks that the application starts.
