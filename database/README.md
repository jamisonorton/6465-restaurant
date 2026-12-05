# Craving Index Database Setup

Craving Index uses SQLite through PHP PDO, following the course lab structure. This package creates five related tables and fictional sample data. The restaurant directory currently uses the database; the other prototype pages still need integration.

## Files

| File | Purpose |
| --- | --- |
| `database/setup-database.sql` | Creates the tables, indexes, and constraints |
| `database/seed-database.php` | Adds fictional sample data and hashed test-account passwords |
| `database/craving-index.db` | Generated local database; recreate using the scripts below |
| `config/db.php` | Provides `openDatabase()` and enables foreign keys |
| `repositories/restaurantPDO.php` | Provides `listRestaurantsWithRatings()` using SQL JOINs |
| `restaurants/index.php` | Displays restaurant data and aggregate ratings from SQLite |
| `Entity Relationship Diagram.pdf` | Database diagram in the repository root |

## Requirements

- PHP 8 with PDO and PDO SQLite enabled.
- The `sqlite3` command-line tool.
- A writable `database` directory and database file for application writes.

Check the environment in Codespaces:

```bash
php -v
php -m
sqlite3 --version
```

In the PHP module list, confirm `PDO` and `pdo_sqlite` are present.

## First setup

Run from the repository root, using a new database:

```bash
sqlite3 -bail database/craving-index.db < database/setup-database.sql
php -l database/seed-database.php
php database/seed-database.php
```

Successful seeding prints:

```text
Sample data created successfully.
users: 23 rows
restaurants: 20 rows
restaurant_accounts: 3 rows
restaurant_subscriptions: 3 rows
menu_items: 41 rows
restaurant_featured_items: 0 rows
reviews: 43 rows
menu_item_votes: 0 rows
restaurant_follows: 40 rows
Foreign keys: passed
Required account password verification: passed
```

That is 173 records across the nine tables. Seeding also prints the required classroom accounts.

**Do not delete a teammate's working database to rerun setup.** The seed script refuses to run if any of the nine tables contains records, and it rolls back if any insert or verification fails. The schema script does not erase rows, but `CREATE TABLE IF NOT EXISTS` does not upgrade existing table definitions. Coordinate later schema changes separately.

## Restaurant owner accounts

The fresh-database seed above creates the three restaurant owner accounts. If your database was seeded before restaurant accounts were added, first apply the current schema to create any missing tables, then run this from the repository root before starting the application:

```bash
sqlite3 -bail database/craving-index.db < database/setup-database.sql
php database/seed-restaurant-accounts.php
```

The script expects the demo restaurants Canyon Kitchen, The Copper Grill, and Sakura Roll House to exist. It adds their owner logins, restaurant links, and active demo subscriptions. It is safe to rerun: existing passwords and subscription settings are left unchanged.

| Restaurant | Username | Password |
| --- | --- | --- |
| Canyon Kitchen | `canyon_owner` | `CanyonKitchen2026!` |
| The Copper Grill | `copper_owner` | `CopperGrill2026!` |
| Sakura Roll House | `sakura_owner` | `SakuraRoll2026!` |

## Required classroom accounts

| Username | Password | Stored role |
| --- | --- | --- |
| `bsmith` | `mysecret` | `admin` |
| `pjones` | `acrobat` | `user` |

Emails are `bsmith@example.com` and `pjones@example.com`. Additional fictional accounts are `demo03` through `demo20`, with password `ClassDemo2026!` and role `user`.

The seed script uses `password_hash()` and verifies the two required passwords with `password_verify()`. These are disposable classroom credentials. The accounts existing in SQLite does not implement login, sessions, or authorization: those features must be connected by the team. The required `pjones` password has seven characters; any form-level minimum must allow the instructor-provided account to log in.

## Verify setup

```bash
sqlite3 database/craving-index.db ".tables"
php -l config/db.php
php -l repositories/restaurantPDO.php
php -l restaurants/index.php
php -r 'require "config/db.php"; $pdo = openDatabase(); echo "Users: " . $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() . PHP_EOL; echo "Foreign keys: " . $pdo->query("PRAGMA foreign_keys")->fetchColumn() . PHP_EOL;'
```

Expected connection output:

```text
Users: 20
Foreign keys: 1
```

Verify the JOIN:

```bash
php -r 'require "config/db.php"; require "repositories/restaurantPDO.php"; $rows = listRestaurantsWithRatings(openDatabase()); echo "Restaurants: " . count($rows) . PHP_EOL; print_r($rows[0]);'
```

On the freshly seeded data, Canyon Kitchen is first, with 3 items, 5 reviews, and an average rating of 4.2. There are 20 restaurants. Open `/restaurants/index.php` in the application preview to see these database results in the interface.

The user has verified the seed counts, foreign keys, password checks, connection, JOIN output, and the 20-row restaurant directory in Codespaces. Those observations cover the database setup and directory read flow; they do not establish working CRUD on the other pages.

## Connecting PHP pages

From a page directly inside `restaurants`, `menu`, or `security`:

```php
require_once __DIR__ . '/../config/db.php';
$pdo = openDatabase();
```

Load the required repository with `require_once` as well. Keep database access in repository functions and use prepared statements for input values. Handle database errors without exposing SQL or internal details to visitors. Escape text with `htmlspecialchars()` when displaying it in HTML.

`openDatabase()` reuses one connection within the request. It returns associative results, throws exceptions on errors, and enables foreign-key enforcement. New independent connections must also enable `PRAGMA foreign_keys = ON`.

## Schema agreement

| Table | Primary key | Important integration details |
| --- | --- | --- |
| `users` | `user_id` | `username`, `email`, `password_hash`, `role`, `status`; roles are exactly `admin` / `user`; statuses are `Active` / `Inactive` |
| `restaurants` | `restaurant_id` | `name`, `cuisine`, `address`, `phone`, `description`, `status`; statuses are `Active` / `Archived` |
| `menu_items` | `item_id` | `restaurant_id`, `item_name`, `category`, `price`, `description`, `status`; statuses are `Available` / `Archived` |
| `reviews` | `review_id` | `item_id`, `user_id`, integer `rating` from 1 to 5, `review_text` |
| `restaurant_follows` | `follow_id` | `user_id`, `restaurant_id`, `followed_at`; each user/restaurant pair is unique |

All tables except follows have `created_at`. The SQL script is the authoritative source for all constraints and defaults.

- `menu_items.item_name` differs from the old PHP sample array's `name` key. Map it deliberately when replacing the arrays.
- Restaurant identity travels in `restaurant_id`; item identity travels in `id` in the current Menu links. Validate IDs and use them in database lookups instead of always showing item 1.
- Review authors must come from the authenticated user's identity, rather than an untrusted form field.
- Referenced restaurants, items, and users cannot be permanently deleted while child records exist. Archive/deactivate them to preserve history. A follow row can be removed to unfollow a restaurant; review deletion can remove a review row if authorized.
- Roles stored in the database do not protect pages by themselves. Each protected page and action needs server-side authentication and role/ownership checks.

## Rating JOIN

`listRestaurantsWithRatings()` uses two LEFT JOINs:

```text
restaurants -> menu_items -> reviews
```

It retains restaurants with no items or reviews. `COUNT(DISTINCT m.item_id)` prevents multiple reviews from inflating the item count; `COUNT(v.review_id)` counts reviews; `AVG(v.rating)` averages all individual review ratings. No-review results have a NULL average, displayed as “No reviews yet.”

This administrator directory includes archived restaurants and historical reviews on archived dishes. A public directory should filter restaurant status as appropriate. Ratings and item counts should have the same documented meaning wherever they appear.

## Preview and database file protection

The plain PHP development server serves files from its document root. Before sharing a runnable preview, configure a router or document root that blocks direct access to `database`, `config`, repository code, and other internal files, following the course's Lab 7 example. Keep Codespaces port visibility Private during development. Database file protection and server-side role checks still need team integration.

## Remaining team integration

- Connect restaurant detail, add, edit, and archive actions to the database.
- Connect menu and review pages to the correct records and database writes.
- Implement user management, login, sessions, logout, and authorization.
- Implement following if retained in the agreed project scope.
- Update use cases and wireframes to match final behavior.
- Confirm the five required CRUD sets and two multi-entity interactive use cases with the team; the five-table schema alone does not complete those requirements.
