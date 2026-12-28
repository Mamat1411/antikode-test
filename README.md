# Antikode - Backend Developer Test

A platform for brands, their outlets and their members, built with Laravel 13, Inertia.js v3, React 19 and PostgreSQL 18. It covers an admin CMS and APIs for finding outlets and redeeming vouchers with points.

## Status

| Feature                                         | State |
| ----------------------------------------------- | ----- |
| Brand management (create, view, edit, delete)   | Done  |
| Outlet management (create, view, edit, delete)  | Done  |
| Seed data from `outlets.csv`                    | Done  |
| Nearest outlet API (`GET /api/outlets/nearest`) | Done  |
| Member authentication API                       | Done  |
| Redeem voucher API (`POST /api/vouchers/claim`) | Done  |
| Point and voucher history API                   | Done  |
| Redemptions per outlet in the CMS               | Done  |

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
| `POST /api/vouchers/claim` | Yes   | Redeem a voucher (10 requests per minute)         |
| `GET /api/points/history`  | Yes   | The member's point history and voucher codes      |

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

Registration takes `name`, `email`, `password` (at least 8 characters) and `password_confirmation`. A new member starts with 500 points, and so does the seeded member.

### Redeem a voucher

The promo runs every day from 10:00 to 12:00 **Jakarta time**, and the API answers 403 outside those hours. The tests set the clock themselves, so they run at any time of day.

A member redeems a voucher in these steps:

1. **Find an outlet.** `GET /api/outlets/nearest` with the member's position returns the closest outlet and its `id`. It needs no account.
2. **Log in.** `POST /api/auth/login` returns the token.
3. **Redeem.** `POST /api/vouchers/claim` with that `outlet_id`. The outlet decides the brand: the member gets one of that brand's vouchers, 100 points are taken, and the redemption is recorded for the outlet.
4. **Use the code.** The member shows it at the outlet. It stays available in the point history.

Claiming and redeeming are one step here, so the outlet is chosen before the code is issued. The nearest outlet API has no brand filter: it returns the closest outlet of any brand.

```bash
curl -X POST http://localhost:8000/api/vouchers/claim \
    -H "Authorization: Bearer <token>" \
    -H "Accept: application/json" \
    -d outlet_id=<outlet id>
```

```json
{
    "status": 200,
    "message": "Voucher Successfully Claimed",
    "data": {
        "code": "SENJA482",
        "brand": "Kopi Senja",
        "outlet": "Senja Bandung",
        "claimed_at": "2026-12-28T10:00:00+07:00"
    }
}
```

| Status | When                                            |
| ------ | ----------------------------------------------- |
| 401    | No valid token                                  |
| 403    | Outside promo hours, or the account is an admin |
| 404    | The outlet does not exist                       |
| 409    | The brand has no voucher left                   |
| 422    | `outlet_id` is invalid, or under 100 points     |
| 429    | More than 10 requests in a minute               |

### Point history

```bash
curl http://localhost:8000/api/points/history \
    -H "Authorization: Bearer <token>"
```

Returns 10 entries per page, newest first, with `links` and `meta` for paging (`?page=2`). Each entry has `amount` (positive for points received, negative for points spent), `created_at` and `voucher`. `voucher` holds the code, brand, outlet and redemption time, or is `null` when the entry is not a redemption.

## CMS

Log in at http://localhost:8000 to manage brands and outlets. An outlet's detail page lists its redemptions: voucher code, member and time (WIB).

### Useful commands

```bash
# Run every check: formatting, linting, type checks, static analysis and tests
docker compose exec app composer ci:check

# Run the tests only
docker compose exec app php artisan test

# Run the concurrency tests on PostgreSQL (not part of the two commands above)
docker compose exec app composer test:concurrency

# Rebuild the database and seed it again (deletes all data)
docker compose exec app php artisan migrate:fresh --seed
```

## Database

![Entity relationship diagram](docs/Antikode%20Test%20ERD.png)

The migrations are the source of truth. The diagram's source is [`docs/erd.eraser`](docs/erd.eraser), a plain text file written in [Eraser](https://www.eraser.io)'s diagram-as-code syntax. To edit or redraw it, create an entity relationship diagram in Eraser and paste in the contents of the file.

Reading the file: each block is a table with its columns and types. `a.x > b.y` is a many-to-one relationship and `a.x - b.y` is one-to-one. `composite_unique` is a label of ours, not Eraser syntax: the marked columns are unique together.

## Technical decisions

**Inertia for the CMS, tokens for the API.** The CMS uses Inertia with React and Laravel's session authentication, so it needs no separate API or token handling. The member API uses Laravel Sanctum bearer tokens, which stay valid until logout. Routes are called from TypeScript through Laravel Wayfinder, and UI components come from shadcn/ui.

**Access control.** Users have a `role` column (`admin` or `user`, the latter being a member). The web application is for admins only: its login refuses members, and a middleware protects the dashboard, brands, outlets and settings pages. The API login does the reverse and refuses admin accounts, so an admin password alone never yields a token.

**UUID primary keys** are the standard for every table of the application, users included, so identifiers in URLs and API responses cannot be guessed by counting. Framework tables that do not need them, such as jobs, keep Laravel's defaults.

**Layering.** Controllers stay thin: validation lives in Form Requests and data access lives in service classes.

**Unique names.** Brand names are unique, and outlet names are unique within their brand, ignoring letter case. The application enforces the case-insensitive rule. The database unique indexes are case-sensitive and act as a backstop against exact duplicates.

**Coordinates** are stored as `decimal(10,7)`. An outlet may have no coordinates, but latitude and longitude must be filled in together.

**Nearest outlet.** The database computes the Haversine distance, sorts by it and returns one row, so PHP never loads every outlet. No PostGIS extension is needed. The query still computes the distance for every outlet with coordinates; a spatial index would be the next step for a large table.

**Redeeming under a rush.** One database transaction covers the whole redemption:

1. It locks one unclaimed voucher of the brand with `FOR UPDATE SKIP LOCKED`, so two requests never get the same code and they do not queue behind each other.
2. It takes the points with a single `UPDATE ... WHERE points >= 100`, so many requests from one member cannot spend the same points twice.
3. It writes the point history. If any step fails, everything rolls back.

The database backs this up with a `CHECK (points >= 0)` constraint, unique voucher codes and at most one history row per voucher.

One side effect of `SKIP LOCKED`: while the last voucher is locked by a request that then fails (for example, not enough points), another request can be told it is sold out. The voucher is free again right after, so a retry gets it.

**Points** are kept as a balance in `users.points`, which is cheap to read and to check, and as a history in `point_transactions`. Both change in the same transaction.

**Deleting** a brand also deletes its outlets and unclaimed vouchers (database cascade). A brand or outlet with redemptions cannot be deleted, because that would erase what members paid for.

**Brand and outlet lists** are paginated on the server (5, 10, 25 or 50 rows) and search as you type, after a 300 ms pause.

**Testing and code quality.** Feature tests are written with Pest and run against an in-memory SQLite database (3.35 or later has the math functions the distance query needs). SQLite has no row locks, so the concurrency tests use a separate PostgreSQL database (`antikode_testing`, created on first run). They fork one process per request: 20 members competing for 3 vouchers, and one member with 100 points sending 10 requests at once. PHPStan runs at level 7, without requiring generic and iterable types in PHPDoc.

## Kept simple on purpose

These choices fit the size of this test. The last column is what I would do if the application grew.

| Area               | Now                                          | When it grows                                                    |
| ------------------ | -------------------------------------------- | ---------------------------------------------------------------- |
| Promo rush         | PostgreSQL locks, request answered directly  | Keep stock in Redis to turn away late requests, or queue them    |
| Retried requests   | A retry after a lost response redeems again  | Accept an idempotency key                                        |
| Rate limit         | Per member                                   | Also per IP address, or a waiting room in front of the promo     |
| Promo rules        | Hours and price are fixed in code            | A promotions table managed in the CMS                            |
| Vouchers           | Created by the seeder                        | Manage and generate them in the CMS                              |
| Points             | Registration bonus and redemption only       | Ways to earn, entry types, expiry and balance reconciliation     |
| Outlet import      | Seeder                                       | CSV upload in the CMS with a validation report, run on the queue |
| Nearest outlet     | Haversine over every outlet with coordinates | PostGIS with a spatial index                                     |
| API tokens         | Valid until logout                           | Expiry and refresh                                               |
| Redemption reports | A list on each outlet page                   | Filters, totals per brand and export                             |
| Load testing       | Concurrency tests with a few processes       | Load test the running stack with a tool such as k6               |
| Deployment         | Docker Compose for development               | A production image and pipeline                                  |

## Assumptions

- An outlet belongs to exactly one brand.
- Only admins use the web application. Members use the API only.
- "The user's coordinates" in the brief means the position sent with the request. Finding the nearest outlet therefore needs no account.
- Redeeming vouchers and viewing point history need a member account, because points belong to a person. Registration is open to anyone.
- Email addresses are deliberately not verified, to make testing easy: a new member is marked as verified at registration, so no mail server or inbox is needed. A real project must verify the address before the account can be used.
- Members cannot delete their account: the brief does not ask for it, the API offers no way to do it, and the web settings page is for admins only.
- `outlets.csv` is reference data loaded by the seeder. The CMS has no CSV upload.

### Vouchers and points

- "A brand has 3 voucher codes" means three single-use codes in total, not three per day. Once claimed, a code is gone.
- The seeder creates the 3 vouchers of every seeded brand. A brand added later in the CMS has none, because the brief does not ask for voucher management.
- One request redeems one voucher. A member may redeem again while they have points and the brand has vouchers, because the brief sets no limit per member.
- "Redeem at any of the brand's outlets" means the member chooses the outlet when redeeming, and the redemption is recorded for that outlet. Using the code at the counter is not tracked.
- The promo runs daily, from 10:00:00 up to but not including 12:00:00 Jakarta time. The brief gives hours but no dates.
- The brief does not say how members get points, so each new member receives 500. This exists to make the API testable.
- Redemptions cannot be cancelled or refunded, and vouchers and points do not expire.

The file contains some inconsistent rows, which were cleaned before seeding:

| Problem                                                    | Handling                  |
| ---------------------------------------------------------- | ------------------------- |
| Senja Bandung has latitude and longitude swapped           | Swapped back              |
| Pagi Bogor uses a comma as the decimal separator           | Converted to a point      |
| Pagi Tebet has no coordinates                              | Stored as empty           |
| Senja Sudirman appears twice                               | Seeded once               |
| `kopi senja` differs only in letter case from `Kopi Senja` | Treated as the same brand |

This gives 2 brands and 7 outlets from the file. The seeders also add 10 random brands and 10 random outlets, placed anywhere in the world, as demo data. That makes 12 brands with 3 vouchers each.
