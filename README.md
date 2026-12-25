# Antikode - Backend Developer Test

A platform for brands, their outlets and their members, built with Laravel 13, Inertia.js v3, React 19 and PostgreSQL 18. It covers an admin CMS and APIs for finding outlets and redeeming vouchers with points.

## Status

| Feature                                         | State       |
| ----------------------------------------------- | ----------- |
| Brand management (create, view, edit, delete)   | Done        |
| Outlet management (create, view, edit, delete)  | Done        |
| Seed data from `outlets.csv`                    | Done        |
| Nearest outlet API (`GET /api/outlets/nearest`) | Not started |
| Part 2: vouchers, points and redemptions        | Not started |

## Running the application

You need Docker with Docker Compose.

```bash
git clone https://github.com/Mamat1411/antikode-test.git
cd antikode-test
docker compose up --build
```

**Linux only:** if `id -u` does not print 1000, start it like this instead, so files created by the containers belong to your user:

```bash
HOST_UID=$(id -u) HOST_GID=$(id -g) docker compose up --build
```

On start, a one-off `setup` service creates `.env`, installs the dependencies, generates the application key, runs the migrations and, if there are no users yet, seeds the database.

| What            | Where                                                                      |
| --------------- | -------------------------------------------------------------------------- |
| Application     | http://localhost:8000                                                      |
| Vite dev server | http://localhost:5173                                                      |
| PostgreSQL      | `localhost:5434`, database `antikode_test`, user `root`, password `secret` |

The ports 8000 and 5173 can be changed with `APP_PORT` and `VITE_PORT`.

### Logging in

| Email              | Password   |
| ------------------ | ---------- |
| `test@example.com` | `password` |

This account is an admin. Public registration is disabled.

### Useful commands

```bash
# Run every check: formatting, linting, type checks, static analysis and tests
docker compose exec app composer ci:check

# Run the tests only
docker compose exec app php artisan test

# Rebuild the database and seed it again (deletes all data)
docker compose exec app php artisan migrate:fresh --seed
```

## Technical decisions

**Inertia for the CMS.** The CMS uses Inertia with React and Laravel's session authentication, so it needs no separate API or token handling. Routes are called from TypeScript through Laravel Wayfinder, and UI components come from shadcn/ui.

**Access control.** Users have a `role` column, and a middleware limits the dashboard, brands and outlets to admins.

**UUID primary keys** are the standard for every table of the application, users included, so identifiers in URLs and API responses cannot be guessed by counting. Framework tables that do not need them, such as jobs, keep Laravel's defaults.

**Layering.** Controllers stay thin: validation lives in Form Requests and data access lives in service classes.

**Unique names.** Brand names are unique, and outlet names are unique within their brand, ignoring letter case. The application enforces the case-insensitive rule. The database unique indexes are case-sensitive and act as a backstop against exact duplicates.

**Coordinates** are stored as `decimal(10,7)`. An outlet may have no coordinates, but latitude and longitude must be filled in together.

**Deleting a brand** also deletes its outlets (database cascade). The confirmation dialog says so.

**Lists** are paginated on the server (5, 10, 25 or 50 rows) and search as you type, after a 300 ms pause.

**Testing and code quality.** Feature tests are written with Pest and run against an in-memory SQLite database. PHPStan runs at level 7, without requiring generic and iterable types in PHPDoc.

## Assumptions

- An outlet belongs to exactly one brand.
- Only admins use the CMS.
- `outlets.csv` is reference data loaded by the seeder. The CMS has no CSV upload.

The file contains some inconsistent rows, which were cleaned before seeding:

| Problem                                                    | Handling                  |
| ---------------------------------------------------------- | ------------------------- |
| Senja Bandung has latitude and longitude swapped           | Swapped back              |
| Pagi Bogor uses a comma as the decimal separator           | Converted to a point      |
| Pagi Tebet has no coordinates                              | Stored as empty           |
| Senja Sudirman appears twice                               | Seeded once               |
| `kopi senja` differs only in letter case from `Kopi Senja` | Treated as the same brand |

This gives 2 brands and 7 outlets from the file. The seeders also add 10 random brands, 10 random outlets and 10 non-admin users as demo data.
