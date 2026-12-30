# Deployment

## Settings

Start from `.env.example`. Check at least these settings on a server:

| Setting | Value |
|---|---|
| `APP_ENV` | `staging` or `production`, never `local`: that creates an administrator with a public password |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Create once with `php artisan key:generate`. Keep it when updating |
| `APP_URL` | The public address, used in password reset links |
| `DB_*` | The Cities database |
| `MAIL_*` | A working mail server. With `MAIL_MAILER=log`, reset links only appear in the log |

### Redis

The Dashboard uses the Redis server of the Cities servers to tell them about changes. This is optional.

| Setting | Value |
|---|---|
| `REDIS_CLIENT` | `predis`, which needs no PHP extension |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` | The same as under `redis` in `config.yml` of Cities |
| `CITIES_SYNC_STREAM` | The value of `redis.streams.sync` in `config.yml` of Cities |

When Redis runs on another machine, open its port only for the Dashboard and the game servers, never for the internet.

### Web server

Point the web server to the `public` folder. Behind a proxy, configure trusted proxies in `bootstrap/app.php`.
Otherwise all users share the IP address of the proxy and block each other.

## First installation

1. Install the packages and create the tables in an empty database:

   ```sh
   composer install --no-dev
   npm ci
   npm run build
   php artisan migrate --force
   ```

2. Add the reference data. The test user and test players are skipped, unless `APP_ENV` is `local` or `testing`:

   ```sh
   php artisan db:seed --force
   ```

3. Register the first user on the website and give it access:

   ```sh
   php artisan users:make-superadmin user@example.com
   ```

4. Open `/health`. Every line should show `OK`.

The seeders can run again. They keep the game clock, existing role assignments, and the countries and chat colors that
staff changed. They restore the original values of the languages, onboarding states and catalog items they manage.

## Update

1. Read **Before updating** in the pull request, and in the
   [Cities changelog](https://github.com/CarbonNetwork-MC/CarbonNetworkCities/blob/staging/CHANGELOG.md) when the
   plugin is updated too.
2. Back up the database when there are migrations.
3. Get the new version and run:

   ```sh
   php artisan down
   composer install --no-dev
   npm ci
   npm run build
   php artisan migrate --force
   php artisan db:seed --force --class=RolesAndPermissionsSeeder
   php artisan optimize:clear
   php artisan up
   ```

4. Check `/health` and log in.
5. Only then start the plugin versions that need the new tables.

## Rollback

Put the previous version back, install its packages, build the assets and run `php artisan optimize:clear`. Keep the
database: rolling back a migration can delete player data. See the
[rollback runbook](https://github.com/CarbonNetwork-MC/CarbonNetworkCities-Documentation/blob/master/output/runbooks/rollback.md).
