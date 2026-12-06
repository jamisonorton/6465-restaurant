# Restaurant Owner Menu Management Use Cases

## UC-O1 View and Manage the Restaurant Menu

Actor: Restaurant Owner

Goal: View the restaurant’s complete menu and access menu management actions.

Preconditions:
- The restaurant owner is logged in.
- The owner account is linked to a restaurant.
- The owner has opened the restaurant dashboard.

Trigger:
- The owner selects the dashboard or menu-management navigation option.

Main flow:
1. The system loads the restaurant associated with the owner account.
2. The system displays the restaurant name, subscription status, monthly fee, featured item, and menu items.
3. The system includes available and archived menu items so the owner can manage both states.
4. The owner reviews item names, categories, prices, statuses, and featured status.
5. The owner selects an available action: Add Menu Item, Edit, Archive, Restore, Feature, Replace Featured Item, or Remove Feature.

Alternative flows:
- Owner account is not linked to a restaurant: The system displays a helpful authorization or account-configuration message.
- Restaurant not found: The system displays an error and does not show menu actions.
- The owner has no menu items: The system displays "You have not added menu items yet."
- The owner has an inactive subscription: The system explains that an active Premium subscription is required to feature a menu item.

Postcondition:
- The owner can review the restaurant menu and continue to a menu management action.
- No database values change from viewing the dashboard.

Final submission behavior:
- The dashboard displays the owner’s menu and current status directly from the database.
- Available and archived items remain visible to the owner for management.
- Only menu items belonging to the owner’s restaurant can be managed.

Related pages:
- restaurant/index.php
- menu/index.php

## UC-O2 Create Menu Item

Actor: Restaurant Owner

Goal: Add a new menu item to the owner’s restaurant menu.

Preconditions:
- The owner is logged in and linked to a restaurant.
- The restaurant exists.
- The owner has selected Add Menu Item from the restaurant dashboard.

Trigger:
- The owner selects + Add Menu Item.

Main flow:
1. The system displays an empty menu item form for the owner’s restaurant.
2. The owner enters the item name, category, price, and optional description.
3. The owner selects Add Menu Item.
4. The system validates required fields, text lengths, and the nonnegative price format.
5. The system creates the menu item with Available status and links it to the owner’s restaurant.
6. The system redirects to the restaurant dashboard and confirms that the menu was updated.

Alternative flows:
- Missing item name or category: The system identifies the required field and prompts the owner to complete it.
- Invalid price: The system requires a nonnegative numeric value with no more than two decimal places.
- Item name, category, or description exceeds its text limit: The system identifies the field and asks the owner to shorten it.
- Cancel: The owner returns to the restaurant dashboard without creating an item.
- Database save fails: The system displays an error and keeps the submitted form values available for correction or retry.
- Unauthorized restaurant ID or direct request: The system rejects the request and prevents the owner from adding an item to another restaurant.

Postcondition:
- A new Available menu item is associated with the owner’s restaurant.
- The restaurant dashboard includes the new item.

Final submission behavior:
- The submitted menu item is stored in the database.
- The owner is redirected to the dashboard with a successful update notice.
- CSRF validation protects the form submission.

Related page:
- menu/add.php

## UC-O3 Update Menu Item

Actor: Restaurant Owner

Goal: Update an existing menu item belonging to the owner’s restaurant.

Preconditions:
- The owner is logged in and linked to a restaurant.
- The target menu item exists.
- The target item belongs to the owner’s restaurant.

Trigger:
- The owner selects Edit for a menu item on the restaurant dashboard.

Main flow:
1. The system retrieves the selected menu item.
2. The system displays an edit form prefilled with the item name, category, price, and description.
3. The owner modifies one or more fields.
4. The owner selects Save Changes.
5. The system validates required fields, text lengths, and the price format.
6. The system updates the menu item record and redirects to the dashboard.
7. The system confirms that the menu was updated.

Alternative flows:
- Item not found: The system displays a not-found error.
- Missing or invalid information: The system identifies the invalid fields and asks the owner to correct them.
- Cancel: The owner returns to the dashboard without saving changes.
- Unauthorized item: The system rejects access when the item belongs to another restaurant.
- Database update fails: The system displays an error and leaves the existing item unchanged.

Postcondition:
- The menu item contains the validated updates.
- If canceled or failed, the item remains unchanged.

Final submission behavior:
- The updated item is stored in the database.
- The owner returns to the dashboard with a successful update notice.
- CSRF validation protects the form submission.

Related page:
- menu/edit.php

## UC-O4 Archive or Restore Menu Item

Actor: Restaurant Owner

Goal: Hide an available menu item or restore an archived item while preserving the item and its review history.

Preconditions:
- The owner is logged in and linked to a restaurant.
- The target menu item exists.
- The target item belongs to the owner’s restaurant.

Trigger:
- The owner selects Archive or Restore for a menu item on the restaurant dashboard.

Main flow:
1. The system identifies whether the selected item is Available or Archived.
2. If Available, the system displays an archive confirmation page explaining that the item will be hidden while reviews are preserved.
3. If Archived, the system displays a restore confirmation page explaining that the item will become available again.
4. The owner confirms the action.
5. The system changes the item status to Archived or Available.
6. The system redirects to the owner dashboard and confirms that the menu was updated.

Alternative flows:
- Cancel: The owner returns to the dashboard without changing item status.
- Item not found: The system displays a not-found error.
- Unauthorized item: The system rejects access when the item belongs to another restaurant.
- Invalid action: The system rejects a POST action that does not match the item’s current state.
- Status update fails: The system displays an error and leaves the item unchanged.

Postcondition:
- An archived item is hidden from regular public menu listings while its reviews remain stored.
- A restored item is available again on the restaurant menu.
- Historical review data is preserved.

Final submission behavior:
- The item status is stored in the database.
- The owner dashboard shows the updated status.
- CSRF validation protects the status-changing POST request.

Related page:
- menu/delete.php


