## 6465-restaurant
# Craving Index

Craving Index is a restaurant review application that focuses on individual dishes. Users will be able to discover restaurants, review menu items, and follow their favorite restaurants. Administrators will manage restaurant profiles, menu items, and reviews.

This repository contains Group 11's project for IS 6465-090, Web Based Applications, Fall 2026 at the University of Utah.

## Application prototype

The application includes restaurant and menu screens, review forms, a user profile, and database-backed login. Restaurant/menu and review changes remain prototype forms and do not write to the database.

Login accounts and restaurant/review data are loaded from SQLite using PDO. Authentication uses password hashes and secure PHP sessions; application routes require a login and administrator-only routes enforce their role on the server.

### Restaurant management

- List restaurants and view profile details.
- Display an empty Add Restaurant form.
- Display an Edit Restaurant form prefilled with sample information.
- Show an Archive Restaurant button. The button does not change the restaurant's status.
- Open the restaurant's menu management pages.

### Menu item management

- List sample dishes with categories, prices, and average ratings.
- Calculate the restaurant's aggregate rating from sample review arrays.
- Display Add and Edit Menu Item forms.
- Display a removal confirmation page explaining that historical reviews should be preserved.
- View sample item reviews and open Add, Edit, and Delete Review screens.

## Run the project

You need PHP with PDO SQLite enabled and a web browser. Set up the classroom database once:

```bash
sqlite3 -bail database/craving-index.db < database/setup-database.sql
php database/seed-database.php
```

The seed script creates fictional demo accounts and sample data. Then:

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
| Home (login required) | `/index.php` |
| Restaurant directory | `/restaurants/index.php` |
| Restaurant details | `/restaurants/view.php?id=1` |
| Add restaurant | `/restaurants/add.php` |
| Edit restaurant | `/restaurants/edit.php?id=1` |
| Menu directory | `/menu/index.php?restaurant_id=1` |
| Menu item details and reviews | `/menu/view.php?id=1&restaurant_id=1` |
| Add menu item | `/menu/add.php?restaurant_id=1` |
| Edit menu item | `/menu/edit.php?id=1&restaurant_id=1` |
| Remove menu item | `/menu/delete.php?id=1&restaurant_id=1` |

The item details screen links to review forms and review deletion confirmation. Users can edit or delete only their own reviews; administrators can manage restaurant/menu pages.

## Project structure

```text
includes/       Shared header, navigation, footer, and stylesheet
restaurants/    Restaurant pages, use case documents, and activity diagrams
menu/           Menu item and review pages, use cases, and activity diagrams
security/       Login and logout endpoints
repositories/   PDO helpers for users, reviews, and restaurants
index.php       Home page
PROGRESS.md     Team assignments, decisions, and progress checklist
Reflection.md  Ethics and critical thinking reflection
```

## Design documentation

- [Restaurant wireframes](craving-index-restaurant-wireframes.pdf)
- [Menu wireframes — index, add, delete, and edit](craving-index-menu-wireframes.pdf)
- [Restaurant management use cases](documentation/restaurantManagement-use-cases.md)
- [Menu management use cases](documentation/menu_use_cases.md)
- [Customer review use cases](documentation/customerReview-useCase.md)
- [Ethics and critical thinking reflection](Reflection.md)
- [Team progress and assignments](PROGRESS.md)

The use case documents describe the intended behavior and role permissions; the prototype forms do not yet persist their submissions.

## Authentication and authorization

- All application pages require an active account; unauthenticated requests are redirected to `/security/login.php`.
- The login screen includes a password-change form that verifies the current password and saves a new `PASSWORD_DEFAULT` hash.
- Admin-only restaurant and menu management pages return HTTP 403 to regular users, including direct URL requests.
- Users can view and manage only reviews associated with their account; review writes remain prototype-only.
- Sessions regenerate at login, use HTTP-only/SameSite cookies, expire after 20 minutes idle, and include CSRF tokens on state-changing forms.
- Logout requires a CSRF-protected POST and clears the session and session cookie.

## Prototype limitations

- Add, Edit, Remove, and review submissions display prototype messages without changing stored data. Restaurant archiving is a placeholder button.
- Item details, editing, and removal currently display the burger sample even when a different item ID is supplied. Review editing also uses fixed sample content.
- Search, category browsing, account creation, password recovery, subscriptions, and following are not functional features yet.
- Home page scores and follower counts are illustrative. Menu directory averages are calculated from the sample review arrays.

Persistent CRUD operations, restaurant following, and premium restaurant placement are not implemented yet.

## Team

- Demitri Diamant
- Teddale Simpson
- Jamison Orton
- Kyan Chase
