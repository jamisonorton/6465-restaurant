# User Likes Management Use Cases

## UC-L1 Like/Dislike a Menu Item

Actor: User

Goal: Like a menu item so it can always be returned to easily in the future.

Preconditions:
- The user is authorized to view the list of restaurants, restaurant profiles and menu items for restaurants.
- The restarant menus exist.
- The user has opened the menu item for a particular restaurant's menu.

Trigger:
- The user clicks the Like/Dislike Button.

Main flow:
1. The system records the user's like/dislike and it adds to the count for the particular menu item.
 


Postcondition:
- The like/dislike counter for the particular menu item will be incremented
- The user will be able to view the liked item on his/her profile

Final submission behavior:
- The like/dislike is tallied and the user is able to continue browsing. 
- User is able to view list of liked menu items on their profile page.


Related page:
- menu/view.php
- customer/customer_profile

## UC-L2 View Likes/Dislikes

Actor: User

Goal: User is able to view all menu items they've liked/disliked on their profile page.

Preconditions:
- The user is able to view their profile page that contains their account information and also a list of the reviews they've made.
- The user has already liked/disliked one or more menu items from various restaurants.

Trigger:
- The user clicks on the My Profile buttong that appears in the top right corner after successful login.

Main flow:
1. The system displays the user's profile including their list of reviews and a list of menu items they have liked/disliked.

Alternative flows:
- User has not liked any menu items: User is presented with a message on their profile that says "You have not liked or disliked any menu items yet."

Postcondition:
- The user is able to view the list of all menu items they have liked/disliked.
- No database values are changed.

Final submission prototype behavior:
- User is able to click My Profile button to see their profile, their reviews and all menu items they have liked/disliked no matter the restaurant. 
- User is still able to navigate to the home page and restaurant listing.


Related pages:

- customer/customer_profile



## UC-L3 Un-like/Un-dislike Menu Item

Actor: User

Goal: Remove a like/dislike from a menu item.

Preconditions:
- The user is authorized to view their profle page.
- The list of likes/dislikes appear on the user' profile page.
- The user is authorized to view the list of restaurants, restaurant profiles and menu items for restaurants.
- The restarant menus exist.
- The user has opened the menu item for a particular restaurant's menu.

Trigger:
- The user clicks the like/dislike button to remove their previous entry.

Main flow:
1. The system records the change and the tally of likes/dislikes is changed accordingly

Alternative flows:
- User has not liked any menu items: User is presented with a message on their profile that says "You have not liked or disliked any menu items yet."

Postcondition:
- The like/dislike is subtracted from the menu item
- The menu item is removed from the list of likes the user sees on their profile.

Final Submission behavior:
- Like/Dislike is removed and counter on menu item is adjusted accordingly
- The menu item will be removed from the list of liked items in the user's profile


Related page:
- menu/view.php