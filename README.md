# CarbonNetworkCities - Dashboard

Laravel application where CarbonNetwork players manage their Cities account. This repository also owns the database
schema that the Cities and Onboarding plugins use.

## Requirements

- PHP 8.4.1 or newer with `pdo_mysql`, and `pdo_sqlite` for the tests
- Composer
- Node.js 24
- MariaDB or MySQL

## Run locally

1. Create an empty database.
2. Copy `.env.example` to `.env` and fill in the `DB_*` settings.
3. Install the packages and prepare the application. The seeders add test data, so only use `--seed` locally:

   ```sh
   composer install
   npm ci
   php artisan key:generate
   php artisan migrate --seed
   ```

4. Start the application:

   ```sh
   composer dev
   ```

Open <http://localhost:8000> and log in with the account from `database/seeders/UserSeeder.php`. Without a linked
player you only see the profile and linking pages. See [Account linking](docs/FEATURES.md#account-linking).

## Tests

```sh
composer test
```

This checks the code style and types and runs all tests on an in-memory SQLite database.

## Documentation

| Document | Contents |
|---|---|
| [Contributing](CONTRIBUTING.md) | Branches, code, tests, migrations and pull requests |
| [Features](docs/FEATURES.md) | Accounts, permissions, account linking and languages |
| [Database](docs/DATABASE.md) | What the tables mean and which rules apply |
| [Deployment](docs/DEPLOYMENT.md) | Installing, updating and rolling back on a server |
| [Roadmap](https://github.com/CarbonNetwork-MC/CarbonNetworkCities-Documentation/blob/master/ROADMAP.md#dashboard-rebuild) | Planned work |
