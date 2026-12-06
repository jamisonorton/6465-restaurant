# Restaurant Menu Item Management Use Cases

## UC-M1 Create Menu Item

Actor: Administrator

Goal: Add a new menu item to a restaurant menu.

Preconditions:
- The administrator is logged in and authorized to manage menus.
- The target restaurant exists.
- The administrator has selected the target restaurant.

Trigger:
- The administrator selects Add Menu Item.

Main flow:
1. The system displays an empty menu item form for the target restaurant.
2. The administrator enters the item name, category, price, and optional description.
3. The administrator selects Add Menu Item.
4. The system validates required fields, text lengths, and price format.
5. The system creates an Available menu item linked to the restaurant.
6. The system redirects to the item details page and confirms that the item was created.

Alternative flows:
- Missing item name or category: The system identifies the required field and asks for it.
- Invalid price: The system requires a nonnegative numeric value with no more than two decimal places.
- Text exceeds a limit: Item name and category allow 255 characters or fewer; description allows 2,000 or fewer.
- Invalid or missing restaurant ID: The system responds with a valid-ID or not-found error.
- Cancel: The administrator returns to the restaurant menu without creating an item.
- Save fails: The system logs the error and displays "The menu item could not be saved. Please try again."
- CSRF validation fails: The system rejects the POST request.

Postcondition:
- A new Available menu item is associated with the specified restaurant.

Final submission behavior:
- The item is stored in the menu_items table.
- The created item receives Available status automatically.
- The form is restricted to administrators and protected with a CSRF token.

Related page:
- menu/add.php

## UC-M2 View Menu Items and Item Feedback

Actor: Administrator

Goal: Browse a restaurant menu and view item details, stored reviews, average ratings, and dish-vote totals.

Preconditions:
- The administrator is logged in and authorized to manage menus.
- The target restaurant exists.

Trigger:
- The administrator opens a restaurant menu or selects a menu item.

Main flow:
1. The system loads the restaurant and its menu items.
2. The administrator sees Available and Archived items for management.
3. The menu table displays item name, category, price, average rating, status, and management actions.
4. The administrator selects View to open an item.
5. The system displays item name, category, price, description, status, review count, average rating, and guest reviews.
6. The item page also displays the total likes and dislikes.

Alternative flows:
- No menu items exist: The system displays "No menu items yet."
- Item not found: The system responds with "Menu item not found."
- Invalid item or restaurant ID: The system responds with the applicable ID or not-found error.
- No reviews: The system displays "No reviews yet" or "No reviews have been submitted..."
- Database load fails: The system logs the error and displays a load-error message.

Postcondition:
- The administrator has reviewed the menu and item feedback.
- Viewing data does not change menu or review records.

Final submission behavior:
- Menu and item data are read from SQLite.
- Average ratings and review counts are calculated from saved review records.
- Likes and dislikes are stored separately from 1-to-5 star reviews.

Related wireframes:
- Menu Item Directory
- Menu Item Details

Related pages:
- menu/index.php
- menu/view.php?id=1&restaurant_id=1

## UC-M3 Update Menu Item

Actor: Administrator

Goal: Update an existing menu item's name, category, price, or description.

Preconditions:
- The administrator is logged in and authorized to manage menus.
- The target item exists.
- The item belongs to the selected restaurant.

Trigger:
- The administrator selects Edit.

Main flow:
1. The system retrieves the item and displays a form prefilled with item name, category, price, and description.
2. The administrator modifies one or more fields.
3. The administrator selects Save Changes.
4. The system validates required fields, text lengths, and price format.
5. The system updates the menu_items record and redirects to the item details page.

Alternative flows:
- Invalid item ID: The system responds that a valid menu item ID is required.
- Item not found: The system responds with "Menu item not found."
- Missing or invalid information: The system identifies the fields and asks for correction.
- Cancel: The administrator returns without saving changes.
- Save fails: The system logs the error and displays "The menu item could not be updated. Please try again."
- CSRF validation fails: The system rejects the POST request.

Postcondition:
- The item contains the validated updates.
- If canceled or failed, the item remains unchanged.

Final submission behavior:
- The update is persisted in SQLite.
- Item status and historical reviews are not changed by this use case.
- Direct updates are restricted to administrators.

Related wireframe:
- Edit Menu Item

Related page:
- menu/edit.php?id=1&restaurant_id=1

## UC-M4 Archive or Restore Menu Item

Actor: Administrator

Goal: Hide an Available menu item or restore an Archived menu item while preserving its historical review and dish-vote data.

Preconditions:
- The administrator is logged in and authorized to manage menus.
- The target item exists.
- The item belongs to the selected restaurant.

Trigger:
- The administrator selects Archive or Restore.

Main flow:
1. The system identifies whether the item is Available or Archived.
2. The system displays an archive or restore confirmation page and explains the effect.
3. The administrator confirms the action.
4. The system validates the CSRF token and verifies that the submitted action matches the item's current status.
5. The system changes the item status to Archived or Available.
6. The system redirects to the restaurant menu and confirms the menu update.

Alternative flows:
- Cancel: The administrator returns without changing status.
- Invalid item ID or item not found: The system displays the applicable ID or not-found error.
- Invalid action: The system rejects a POST action that does not match Available-to-Archive or Archived-to-Restore.
- Status update fails: The system logs the error and displays "The menu item status could not be changed. Please try again later."
- CSRF validation fails: The system rejects the request.

Postcondition:
- An archived item is hidden from regular public menus.
- A restored item is Available again on the restaurant menu.
- Historical reviews and dish-vote records remain stored.

Final submission behavior:
- The item status is updated in the menu_items table.
- Administrators see Archived items in management views.

Related wireframes:
- Archive Menu Item
- Restore Menu Item

Related page:
- menu/delete.php?id=1&restaurant_id=1
