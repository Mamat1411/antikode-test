# Antikode - Backend Developer Test

A platform for brands, their outlets and their members, built with Laravel 13, Inertia.js v3, React 19 and PostgreSQL 18. It covers an admin CMS and APIs for finding outlets and redeeming vouchers with points.

## Status

| Feature                                         | State       |
| ----------------------------------------------- | ----------- |
| Brand management (create, view, edit, delete)   | Done        |
| Outlet management (create, view, edit, delete)  | Done        |
| Seed data from `outlets.csv`                    | Done        |
| Nearest outlet API (`GET /api/outlets/nearest`) | Done        |
| Member authentication API                       | Done        |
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

### Accounts

| Email                | Password   | Used for                         |
| -------------------- | ---------- | -------------------------------- |
| `admin@example.com`  | `password` | the CMS at http://localhost:8000 |
| `member@example.com` | `password` | the API                          |

The CMS has no public registration. Members can register through the API.

## API

| Method and path            | Token | Purpose                                           |
| -------------------------- | ----- | ------------------------------------------------- |
| `GET /api/outlets/nearest` | No    | Nearest outlet to a position                      |
| `POST /api/auth/register`  | No    | Create a member account                           |
| `POST /api/auth/login`     | No    | Get a token (members only, 5 attempts per minute) |
| `GET /api/auth/me`         | Yes   | The logged-in member                              |
| `POST /api/auth/logout`    | Yes   | Revoke the token in use                           |

Every response has `status` and `message`. Successful ones may add `data`, and validation failures add `errors`.

### Nearest outlet

```bash
curl "http://localhost:8000/api/outlets/nearest?latitude=-6.9&longitude=107.6"
```

```json
{
    "status": 200,
    "message": "Success",
    "data": {
        "id": "01a2b044-83e1-7628-9b2b-5cad385d42a8",
        "brand": "Kopi Senja",
        "name": "Senja Bandung",
        "address": "Jl. Braga",
        "distance_km": 2.23,
        "latitude": -6.9175,
        "longitude": 107.6098
    }
}
```

`latitude` (-90 to 90) and `longitude` (-180 to 180) are required. Invalid values return 422. If no outlet has coordinates, the response is 404.

### Authentication

```bash
curl -X POST http://localhost:8000/api/auth/login \
    -d email=member@example.com -d password=password
```

Send the returned `data.access_token` as `Authorization: Bearer <token>`.

Registration takes `name`, `email`, `password` (at least 8 characters) and `password_confirmation`.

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

**Inertia for the CMS, tokens for the API.** The CMS uses Inertia with React and Laravel's session authentication, so it needs no separate API or token handling. The member API uses Laravel Sanctum bearer tokens, which stay valid until logout. Routes are called from TypeScript through Laravel Wayfinder, and UI components come from shadcn/ui.

**Access control.** Users have a `role` column (`admin` or `user`, the latter being a member). The web application is for admins only: its login refuses members, and a middleware protects the dashboard, brands, outlets and settings pages. The API login does the reverse and refuses admin accounts, so an admin password alone never yields a token.

**UUID primary keys** are the standard for every table of the application, users included, so identifiers in URLs and API responses cannot be guessed by counting. Framework tables that do not need them, such as jobs, keep Laravel's defaults.

**Layering.** Controllers stay thin: validation lives in Form Requests and data access lives in service classes.

**Unique names.** Brand names are unique, and outlet names are unique within their brand, ignoring letter case. The application enforces the case-insensitive rule. The database unique indexes are case-sensitive and act as a backstop against exact duplicates.

**Coordinates** are stored as `decimal(10,7)`. An outlet may have no coordinates, but latitude and longitude must be filled in together.

**Nearest outlet.** The database computes the Haversine distance, sorts by it and returns one row, so PHP never loads every outlet. No PostGIS extension is needed. The query still computes the distance for every outlet with coordinates; a spatial index would be the next step for a large table.

**Deleting a brand** also deletes its outlets (database cascade). The confirmation dialog says so.

**Lists** are paginated on the server (5, 10, 25 or 50 rows) and search as you type, after a 300 ms pause.

**Testing and code quality.** Feature tests are written with Pest and run against an in-memory SQLite database (3.35 or later has the math functions the distance query needs). PHPStan runs at level 7, without requiring generic and iterable types in PHPDoc.

## Assumptions

- An outlet belongs to exactly one brand.
- Only admins use the web application. Members use the API only.
- "The user's coordinates" in the brief means the position sent with the request. Finding the nearest outlet therefore needs no account.
- Redeeming vouchers and viewing point history will need a member account. Registration is open to anyone.
- Email addresses are deliberately not verified, to make testing easy: a new member is marked as verified at registration, so no mail server or inbox is needed. A real project must verify the address before the account can be used.
- Members cannot delete their account: the brief does not ask for it, the API offers no way to do it, and the web settings page is for admins only.
- `outlets.csv` is reference data loaded by the seeder. The CMS has no CSV upload.

The file contains some inconsistent rows, which were cleaned before seeding:

| Problem                                                    | Handling                  |
| ---------------------------------------------------------- | ------------------------- |
| Senja Bandung has latitude and longitude swapped           | Swapped back              |
| Pagi Bogor uses a comma as the decimal separator           | Converted to a point      |
| Pagi Tebet has no coordinates                              | Stored as empty           |
| Senja Sudirman appears twice                               | Seeded once               |
| `kopi senja` differs only in letter case from `Kopi Senja` | Treated as the same brand |

This gives 2 brands and 7 outlets from the file. The seeders also add 10 random brands and 10 random outlets, placed anywhere in the world, as demo data.
