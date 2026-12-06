# User Likes Management Activity Diagrams

These diagrams describe the intended application behavior for menu-item likes and dislikes.

## UC-L1 Like/Dislike a Menu Item

```mermaid
flowchart TD
	A((Start)) --> B["User opens a menu item"]
	B --> C["User selects Like or Dislike"]
	C --> D{"Does the user already have this reaction?"}
	D -->|Yes| E["Remove the user's previous vote"]
	E --> F["Subtract the matching Like or Dislike count"]
	F --> G["Remove the menu item from the user's profile votes"]
	G --> Z((End))
	D -->|No| H{"Does the user have the opposite reaction?"}
	H -->|Yes| I["Replace the previous reaction with the selected reaction"]
	I --> J["Update both Like and Dislike counts"]
	J --> K["Update the user's profile vote"]
	K --> L["Display the updated counts and selected reaction"]
	L --> Z
	H -->|No| M["Record the user's new Like or Dislike"]
	M --> N["Increment the matching Like or Dislike count"]
	N --> O["Add the menu item to the user's profile votes"]
	O --> L
```

## UC-L2 View Likes/Dislikes

```mermaid
flowchart TD
	A((Start)) --> B["User successfully logs in"]
	B --> C["User selects My Profile"]
	C --> D["System retrieves profile information, reviews, and menu-item votes"]
	D --> E{"Any liked or disliked menu items exist?"}
	E -->|No| F["Display 'You have not liked or disliked any menu items yet.'"]
	F --> G["Allow the user to continue browsing"]
	G --> Z((End))
	E -->|Yes| H["Display list of liked and disliked menu items"]
	H --> I["Show restaurant and menu-item details"]
	I --> J{"User action?"}
	J -->|Open Menu Item| K["Continue to the selected menu item"]
	K --> Z
	J -->|Browse Restaurants| L["Return to the restaurant listing"]
	L --> Z
	J -->|Return Home| M["Return to the home page"]
	M --> Z
```

## UC-L3 Un-like/Un-dislike Menu Item

```mermaid
flowchart TD
	A((Start)) --> B["User opens a menu item or My Profile vote list"]
	B --> C["User selects the currently displayed Like or Dislike button"]
	C --> D{"Does the selected reaction match the stored vote?"}
	D -->|No| E["Continue to UC-L1 to add or switch the reaction"]
	E --> Z((End))
	D -->|Yes| F["Remove the user's stored reaction"]
	F --> G["Subtract one from the matching item count"]
	G --> H["Remove the menu item from the user's profile vote list"]
	H --> I["Display the updated Like and Dislike counts"]
	I --> Z
