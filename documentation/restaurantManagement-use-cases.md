# Restaurant Management Use Cases

## UC-R1 Create Restaurant

Actor: Administrator

Goal: Add a restaurant profile to the directory.

Preconditions:
- The administrator is logged in.
- The administrator has opened the restaurant directory.

Trigger:
- The administrator selects Add Restaurant.

Main flow:
1. The system displays an empty restaurant form with Active selected.
2. The administrator enters the restaurant name, category/cuisine, address, optional phone, optional description, and status.
3. The administrator selects Add Restaurant.
4. The system validates required fields, field lengths, and the status value.
5. The system creates the restaurant in the restaurants table and redirects to the new restaurant details page.

Alternative flows:
- Missing required information: Restaurant name, category/cuisine, and address are required. The system identifies missing fields and asks the administrator to complete them.
- Text exceeds the field limit: The system identifies the field and requires 255 characters or fewer for name and cuisine, 500 or fewer for address, 50 or fewer for phone, and 2,000 or fewer for description.
- Invalid status: The system requires Active or Archived.
- Cancel: The administrator returns to the directory without creating a restaurant.
- Save fails: The system logs the error and displays "The restaurant could not be saved. Please try again." while retaining the entered values.
- CSRF validation fails: The system rejects the POST request.

Postcondition:
- A new restaurant profile exists with the submitted information.

Final submission behavior:
- The submitted profile is stored in SQLite.
- The administrator is redirected to the restaurant details page.
- The restaurant form requires an active administrator session and protects submissions with a CSRF token.

Related page:
- restaurants/add.php

## UC-R2 View Restaurants and Restaurant Details

Actors: Administrator, User

Goal: Browse the restaurant directory and view a restaurant profile, menu link, and aggregate rating information.

Preconditions:
- The account is logged in and active.
- The user has opened the restaurant directory or a restaurant profile.

Trigger:
- The user or administrator opens the restaurant directory, or selects View for a restaurant.

Main flow:
1. The system loads restaurants from SQLite.
2. Regular users see Active restaurants; administrators see Active and Archived restaurants.
3. The directory displays each restaurant's name, cuisine, status, menu-item count, review count, and average rating.
4. The user or administrator selects View for a restaurant.
5. The system displays the restaurant name, status, cuisine, phone, address, description, and menu link.
6. The account reviews the profile and can use the menu link or return to the directory.

Alternative flows:
- Empty directory: The system displays "No restaurants are available." and, for an administrator, provides an Add Restaurant link.
- Archived restaurant: Regular users do not see an archived restaurant or can follow a direct menu/profile request only to receive "Restaurant not found."
- Invalid restaurant ID: The system responds that a valid restaurant ID is required.
- Restaurant not found: The system responds with "Restaurant not found."
- Database load fails: The system logs the error and displays a load-error message.
- Administrator action: The administrator can select Edit Restaurant or Archive/Restore Restaurant.

Postcondition:
- The account has viewed the restaurant information.
- No restaurant information has changed.

Final submission behavior:
- Directory and profile data come directly from SQLite.
- The directory calculates menu-item, review, and average-rating totals from stored data.
- Restaurants without reviews display "No reviews yet."

Related wireframes:
- Restaurant Directory
- Restaurant Details

Related pages:
- restaurants/index.php
- restaurants/view.php?id=1

## UC-R3 Update Restaurant

Actor: Administrator

Goal: Update an existing restaurant profile.

Preconditions:
- The administrator is logged in.
- The target restaurant exists.

Trigger:
- The administrator selects Edit from the directory or Edit Restaurant from the details page.

Main flow:
1. The system retrieves the restaurant and displays a form prefilled with its name, cuisine, address, phone, status, and description.
2. The administrator modifies one or more fields.
3. The administrator selects Save Changes.
4. The system validates required fields, text lengths, and status.
5. The system updates the restaurant record and redirects to the details page.

Alternative flows:
- Invalid restaurant ID: The system responds that a valid restaurant ID is required.
- Restaurant not found: The system responds with "Restaurant not found."
- Missing or invalid information: The system identifies the invalid fields and asks the administrator to correct them.
- Cancel: The administrator returns to the restaurant details without saving changes.
- Save fails: The system logs the error and displays "The restaurant could not be updated. Please try again."
- CSRF validation fails: The system rejects the POST request.

Postcondition:
- The restaurant profile contains the validated changes.
- If canceled or failed, the profile remains unchanged.

Final submission behavior:
- The update is persisted in SQLite.
- The administrator is redirected to the updated restaurant details page.
- Direct requests are restricted to active administrators.

Related wireframe:
- Edit Restaurant

Related page:
- restaurants/edit.php?id=1

## UC-R4 Archive or Restore Restaurant

Actor: Administrator

Goal: Hide a restaurant from public listings or restore an archived restaurant while preserving its profile, menu items, and reviews.

Preconditions:
- The administrator is logged in.
- The target restaurant exists.
- The administrator is viewing the restaurant details page.

Trigger:
- The administrator selects Archive Restaurant or Restore Restaurant.

Main flow:
1. The system identifies whether the restaurant is Active or Archived.
2. The details page presents the matching action and explains the effect.
3. The administrator submits the Archive or Restore action.
4. The system validates the CSRF token and action.
5. The system changes the restaurant status to Archived or Active.
6. The system redirects to the details page and confirms "Restaurant archived successfully." or "Restaurant restored successfully."

Alternative flows:
- Cancel or no submission: The restaurant status remains unchanged.
- Invalid action: The system rejects a POST action that is not archive or restore.
- Status update fails: The system logs the error and displays "The restaurant status could not be updated. Please try again later."
- CSRF validation fails: The system rejects the request.

Postcondition:
- An archived restaurant is hidden from regular users' directory and public menu access.
- A restored restaurant is available again in public listings.
- The restaurant profile, menu items, and review history remain stored.

Final submission behavior:
- The status is updated in the restaurants table.
- Administrators can see archived restaurants and use the restore action.
- Public listing and menu queries continue to exclude archived restaurants.

Related wireframe:
- Restaurant Details

Related page:
- restaurants/view.php?id=1
