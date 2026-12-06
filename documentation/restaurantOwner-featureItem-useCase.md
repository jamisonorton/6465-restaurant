# Restaurant Owner Featured Item Use Cases

## UC-F1 Add a Featured Item

Actor: Restaurant Owner

Goal: Select one available menu item to feature for the owner’s restaurant.

Preconditions:
- The restaurant owner is logged in.
- The owner account is linked to a restaurant.
- The restaurant has an active Premium subscription.
- The restaurant has at least one Available menu item.
- The owner has no current featured item or is viewing an available replacement action.

Trigger:
- The owner selects Feature this item from the restaurant dashboard.

Main flow:
1. The system verifies that the owner is authorized to manage the linked restaurant.
2. The system verifies that the restaurant subscription is Active.
3. The owner selects an Available menu item belonging to the restaurant.
4. The system verifies that the selected item exists, belongs to the restaurant, and has Available status.
5. The system saves the menu item in the restaurant’s featured-item slot.
6. The system redirects to the restaurant dashboard and displays "Featured menu item saved."

Alternative flows:
- The subscription is inactive: The system rejects the feature action and explains that an active Premium subscription is required.
- No menu item is selected: The system asks the owner to choose a valid menu item.
- The item does not exist: The system asks the owner to choose a valid menu item.
- The item belongs to another restaurant: The system rejects the selection.
- The item is Archived: The system asks the owner to choose an Available menu item.
- The database update fails: The system displays "The featured item could not be updated. Please try again."

Postcondition:
- The selected Available menu item is stored as the restaurant’s featured item.
- The item can appear in the public Featured section when the restaurant and subscription remain Active.

Final submission behavior:
- The featured item selection is stored in the restaurant_featured_items table.
- The owner dashboard identifies the item as Featured.
- CSRF validation protects the submitted action.

Related page:
- restaurant/index.php

## UC-F2 View a Featured Item

Actor: Restaurant Owner

Goal: View the restaurant’s currently featured menu item and its public visibility status.

Preconditions:
- The restaurant owner is logged in.
- The owner account is linked to a restaurant.
- The owner has opened the restaurant dashboard.

Trigger:
- The owner opens or refreshes the restaurant dashboard.

Main flow:
1. The system loads the restaurant, subscription status, featured item, and menu items.
2. If a featured item exists, the system displays a "Your featured item" section.
3. The system displays the featured item’s name and category.
4. The system indicates whether the item is currently visible in the public Featured section.
5. The system also marks the matching menu item as Featured in the restaurant menu table.

Alternative flows:
- No featured item exists: The system displays no "Your featured item" section.
- The subscription is inactive: The system displays an active-Premium requirement and does not show the item in the public Featured section.
- The featured item is Archived: The system displays the saved item but explains that it is not currently shown publicly.
- The featured item is unavailable or the database record cannot be loaded: The system does not display that item as publicly featured.
- The owner has no menu items: The system displays "You have not added menu items yet."

Postcondition:
- The owner can review the current featured item and its availability.
- Viewing the featured item does not change any database values.

Final submission behavior:
- The dashboard reads the current featured item and subscription status from the database.
- Public Featured visibility requires an Active subscription, an Active restaurant, and an Available menu item.

Related pages:
- restaurant/index.php
- index.php

## UC-F3 Change or Edit a Featured Item

Actor: Restaurant Owner

Goal: Replace the restaurant’s current featured item with another Available menu item.

Preconditions:
- The restaurant owner is logged in and linked to a restaurant.
- The restaurant subscription is Active.
- The restaurant has a current featured item.
- Another Available menu item belongs to the restaurant.

Trigger:
- The owner selects Replace featured item for an Available menu item.

Main flow:
1. The system verifies that the restaurant subscription is Active.
2. The owner selects Replace featured item for a different Available menu item.
3. The system verifies that the new item exists, belongs to the restaurant, and is Available.
4. The system replaces the item in the restaurant’s existing featured-item slot.
5. The system updates the featured timestamp.
6. The system redirects to the dashboard and displays "Featured menu item saved."

Alternative flows:
- The subscription is inactive: The system rejects the replacement.
- The replacement item is Archived: The system rejects the selection and asks for an Available item.
- The replacement item belongs to another restaurant: The system rejects the selection.
- No replacement item is selected or the item ID is invalid: The system asks the owner to choose a valid menu item.
- The database update fails: The system displays "The featured item could not be updated. Please try again." and reloads the current selection.

Postcondition:
- The previous featured item is no longer stored in the restaurant’s featured-item slot.
- The selected replacement item becomes the restaurant’s one featured item.

Final submission behavior:
- The restaurant_featured_items record is updated through a database upsert.
- The dashboard and public Featured section reflect the replacement when visibility conditions are met.
- CSRF validation protects the submitted action.

Related page:
- restaurant/index.php

## UC-F4 Un-feature a Menu Item

Actor: Restaurant Owner

Goal: Remove the restaurant’s current featured-item selection.

Preconditions:
- The restaurant owner is logged in and linked to a restaurant.
- The owner has opened the restaurant dashboard.
- A featured item record exists.

Trigger:
- The owner selects Remove feature.

Main flow:
1. The system receives the Remove feature action.
2. The system verifies the owner’s CSRF token.
3. The system deletes the restaurant’s featured-item record.
4. The system redirects to the restaurant dashboard.
5. The system displays "Featured menu item removed."

Alternative flows:
- The owner changes their mind before submitting: The owner does not select Remove feature and the record remains unchanged.
- No featured item currently exists: The system has no Remove feature action, and no database deletion is needed.
- The database deletion fails: The system displays "The featured item could not be removed. Please try again." and reloads the current selection.
- The action is submitted without a valid CSRF token: The system rejects the request.

Postcondition:
- The restaurant has no featured item.
- The menu item remains Available or Archived in the normal menu; only its featured designation is removed.
- The item no longer appears in the public Featured section for the restaurant.

Final submission behavior:
- The featured-item record is deleted from restaurant_featured_items.
- The owner dashboard no longer displays the "Your featured item" section.
- Available menu items show Feature this item or can later receive a replacement selection.

Related page:
- restaurant/index.php
