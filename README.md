# Craving Index

Craving Index is a restaurant review application focused on individual dishes. Users can browse restaurants and menus, search by dish, restaurant, location, and category, and write reviews. Administrators manage restaurants, restaurant-specific menus, and subscription records.

This repository contains Group 11's project for IS 6465-090, Web Based Applications, Fall 2026 at the University of Utah.

## Application features

The application uses SQLite through PDO. State-changing forms use server-side validation and CSRF tokens. Successful create, update, archive, restore, and delete actions persist their data in the database.

### Restaurant management

- The restaurant directory reads restaurant profiles and review summaries from SQLite.
- Admins can add and edit restaurant names, cuisines, addresses, phone numbers, descriptions, and status.
- Admins can archive or restore restaurants. Archiving removes a restaurant from regular users' directories and menu listings while preserving its menu items and reviews; admins can still see archived restaurants.

Restaurant form submissions create or update records in the `restaurants` table.

### Menu management

- Each restaurant has a separate menu. The menu page loads items using that restaurant's ID.
- Admins can add and edit item names, categories, prices, and descriptions.
- Admins can archive or restore menu items. Archiving hides an item from regular users and preserves its review history.
- Menu item pages display saved item details, reviews, and review averages.

Menu form submissions create or update records in `menu_items`; archive and restore actions update the item's status.

### Reviews

- Users can submit a 1–5 rating and review text up to 150 characters for an available menu item.
- Users can edit or delete their own reviews. Admins can manage reviews as well.
- Add and edit submissions update the `reviews` table. Confirmed deletions remove the review record.
- After a successful review change, the user is sent to their profile, which lists their saved reviews. Menu pages show the current stored reviews and averages.

### Search

The home page search reads restaurants and menu items from SQLite. A keyword searches restaurant or dish text; location searches the restaurant address; category matches restaurant cuisine or menu category. Multiple filters are combined. Results include links to restaurant profiles, menus, and dish pages. Only active restaurants and available menu items are returned to regular users.

### Admin dashboard and subscriptions

- The Admin Dashboard is available to admin accounts from the navigation bar.
- Admins can record or update a restaurant's subscription status and monthly fee in USD.
- The dashboard lists recorded subscriptions and shows the active subscription count and total active monthly fees.
- Subscription records are stored in `restaurant_subscriptions`. The app records subscription details but does not process payments.

## Run the project

You need PHP with PDO SQLite enabled and a web browser. For a new database, run these commands from the repository root:

```bash
sqlite3 -bail database/craving-index.db < database/setup-database.sql
php database/seed-database.php
```

If you already have a database from an earlier version, rerun the schema command to create any newly added tables, including `restaurant_subscriptions`:

```bash
sqlite3 -bail database/craving-index.db < database/setup-database.sql
```

The schema uses `CREATE TABLE IF NOT EXISTS`, so this adds missing tables without reseeding or replacing existing records. Do not rerun the seed script on a populated database.

Then:

1. Open the repository in GitHub Codespaces, or open a terminal in a local checkout.
2. From the repository root, run:

   ```bash
   php -S 0.0.0.0:8000
   ```

3. In Codespaces, open port **8000** using the **Ports** tab or the **Open in Browser** notification. When running locally, visit `http://localhost:8000`.
4. The site opens at the login page. Leave the terminal running while previewing the pages. Press **Ctrl+C** to stop the server.

Demo credentials:

| Role | Username | Password |
| --- | --- | --- |
| Admin | `bsmith` | `mysecret` |
| User | `pjones` | `acrobat` |

These are fictional classroom-only credentials; do not use them outside the sample database.

The shared layout loads Tailwind CSS from a CDN, so an internet connection is needed for that styling.

## Preview pages

Append these paths to your preview address:

| Screen | Path |
| --- | --- |
| Login | `/security/login.php` |
| Home and search | `/index.php` |
| Restaurant directory | `/restaurants/index.php` |
| Restaurant details | `/restaurants/view.php?id=1` |
| Add restaurant (admin) | `/restaurants/add.php` |
| Edit restaurant (admin) | `/restaurants/edit.php?id=1` |
| Restaurant menu directory | `/menu/index.php` |
| One restaurant's menu | `/menu/index.php?restaurant_id=1` |
| Menu item details and reviews | `/menu/view.php?id=1&restaurant_id=1` |
| Add menu item (admin) | `/menu/add.php?restaurant_id=1` |
| Edit menu item (admin) | `/menu/edit.php?id=1&restaurant_id=1` |
| Archive or restore menu item (admin) | `/menu/delete.php?id=1&restaurant_id=1` |
| Customer profile and reviews | `/customer/customer_profile.php` |
| Admin Dashboard | `/admin/index.php` |
| Manage subscriptions (admin) | `/admin/subscriptions.php` |

Review add, edit, and delete links are available from menu item details and the customer profile. Admin-only routes enforce authorization on the server, including direct URL requests.

## Project structure

```text
admin/          Admin dashboard and subscription management
customer/       Customer profile and saved reviews
database/       SQLite schema, seed script, and database documentation
includes/       Shared header, navigation, footer, and stylesheet
menu/           Restaurant-specific menu and review pages
repositories/   PDO helpers for users, restaurants, menu items, reviews, and subscriptions
restaurants/    Restaurant directory, profile, and management pages
security/       Login and logout endpoints
index.php       Home page, search form, and search results
PROGRESS.md     Team assignments, decisions, and progress checklist
Reflection.md   Ethics and critical thinking reflection
```

## Design documentation

- [Restaurant wireframes](craving-index-restaurant-wireframes.pdf)
- [Menu wireframes — index, add, delete, and edit](craving-index-menu-wireframes.pdf)
- [Restaurant management use cases](documentation/restaurantManagement-use-cases.md)
- [Menu management use cases](documentation/menu_use_cases.md)
- [Customer review use cases](documentation/customerReview-useCase.md)
- [Ethics and critical thinking reflection](Reflection.md)
- [Team progress and assignments](PROGRESS.md)

The design documents describe the original use cases and intended role permissions. The PHP pages now persist restaurant, menu, review, and subscription changes as described above.

## Authentication and authorization

- Application pages require an active account; unauthenticated requests are redirected to `/security/login.php`.
- The login screen verifies credentials against stored password hashes. Its password-change form verifies the current password and saves a new `PASSWORD_DEFAULT` hash in `users`.
- Restaurant and menu management, subscription management, and the Admin Dashboard are admin-only. Server-side checks reject unauthorized direct requests.
- Users can submit reviews and manage only reviews associated with their account. Admins can edit or delete reviews.
- Sessions regenerate at login, use HTTP-only/SameSite cookies, expire after 20 minutes idle, and include CSRF tokens on state-changing forms.
- Logout requires a CSRF-protected POST and clears the session and session cookie.

## Current limitations

- Subscription fees are entered and maintained by an admin; payment collection and verification are not implemented.
- Restaurant following, account creation, and password recovery are not implemented.
- Featured restaurant and top-rated dish sections on the home page still use illustrative sample data. Search results, restaurant menus, and review averages use SQLite data.

## Team

- Demitri Diamant
- Teddale Simpson
- Jamison Orton
- Kyan Chase
