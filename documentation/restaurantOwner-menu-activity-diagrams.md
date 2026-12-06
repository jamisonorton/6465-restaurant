# Restaurant Owner Menu Management Activity Diagrams

These diagrams describe the restaurant owner menu management behavior.

## UC-O1 View and Manage the Restaurant Menu

```mermaid
flowchart TD
	A((Start)) --> B["Restaurant owner opens the dashboard"]
	B --> C{"Owner account linked to a restaurant?"}
	C -->|No| D["Display account configuration or authorization message"]
	D --> Z((End))
	C -->|Yes| E{"Restaurant exists?"}
	E -->|No| F["Display restaurant-not-found error"]
	F --> Z
	E -->|Yes| G["Load restaurant, subscription, featured item, and menu items"]
	G --> H{"Any menu items exist?"}
	H -->|No| I["Display 'You have not added menu items yet.'"]
	H -->|Yes| J["Display available and archived menu items"]
	I --> K{"Owner action?"}
	J --> K
	K -->|Add Menu Item| L["Continue to UC-O2 Create Menu Item"]
	K -->|Edit| M["Continue to UC-O3 Update Menu Item"]
	K -->|Archive or Restore| N["Continue to UC-O4 Archive or Restore Menu Item"]
	K -->|Inactive subscription| O["Explain that Active Premium is required to feature an item"]
	L --> Z
	M --> Z
	N --> Z
	O --> Z
```

## UC-O2 Create Menu Item

```mermaid
flowchart TD
	A((Start)) --> B["Owner selects Add Menu Item"]
	B --> C["System verifies owner and restaurant authorization"]
	C --> D{"Authorized for this restaurant?"}
	D -->|No| E["Reject request and display authorization error"]
	E --> Z((End))
	D -->|Yes| F["Display empty menu item form"]
	F --> G["Owner enters item name, category, price, and description"]
	G --> H{"Owner action?"}
	H -->|Cancel| I["Return to restaurant dashboard without saving"]
	I --> Z
	H -->|Add Menu Item| J["System validates required fields, text lengths, and price"]
	J --> K{"Information valid?"}
	K -->|No| L["Identify invalid fields and preserve entered values"]
	L --> G
	K -->|Yes| M["Create Available menu item for the owner's restaurant"]
	M --> N{"Database save successful?"}
	N -->|No| O["Display save error and keep form values"]
	O --> G
	N -->|Yes| P["Redirect to dashboard and confirm menu update"]
	P --> Z
```

## UC-O3 Update Menu Item

```mermaid
flowchart TD
	A((Start)) --> B["Owner selects Edit for a menu item"]
	B --> C{"Menu item exists?"}
	C -->|No| D["Display not-found error"]
	D --> Z((End))
	C -->|Yes| E{"Item belongs to owner's restaurant?"}
	E -->|No| F["Reject unauthorized request"]
	F --> Z
	E -->|Yes| G["Display prefilled edit form"]
	G --> H["Owner modifies item information"]
	H --> I{"Owner action?"}
	I -->|Cancel| J["Return to dashboard without saving"]
	J --> Z
	I -->|Save Changes| K["System validates required fields, text lengths, and price"]
	K --> L{"Information valid?"}
	L -->|No| M["Identify invalid fields"]
	M --> H
	L -->|Yes| N["Update menu item record"]
	N --> O{"Database update successful?"}
	O -->|No| P["Display update error and leave item unchanged"]
	P --> Z
	O -->|Yes| Q["Redirect to dashboard and confirm menu update"]
	Q --> Z
```

## UC-O4 Archive or Restore Menu Item

```mermaid
flowchart TD
	A((Start)) --> B["Owner selects Archive or Restore"]
	B --> C{"Menu item exists?"}
	C -->|No| D["Display not-found error"]
	D --> Z((End))
	C -->|Yes| E{"Item belongs to owner's restaurant?"}
	E -->|No| F["Reject unauthorized request"]
	F --> Z
	E -->|Yes| G{"Current item status?"}
	G -->|Available| H["Display archive confirmation and explain reviews will be preserved"]
	G -->|Archived| I["Display restore confirmation"]
	H --> J{"Owner confirms archive?"}
	I --> K{"Owner confirms restore?"}
	J -->|Cancel| L["Return to dashboard without changes"]
	L --> Z
	J -->|Confirm| M["Set item status to Archived"]
	K -->|Cancel| L
	K -->|Confirm| N["Set item status to Available"]
	M --> O{"Status update successful?"}
	N --> O
	O -->|No| P["Display status-update error and leave item unchanged"]
	P --> Z
	O -->|Yes| Q["Redirect to dashboard and confirm menu update"]
	Q --> Z
