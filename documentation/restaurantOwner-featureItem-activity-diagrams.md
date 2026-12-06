# Restaurant Owner Featured Item Activity Diagrams

These diagrams describe how a restaurant owner manages a featured menu item.

## UC-F1 Add a Featured Item

```mermaid
flowchart TD
	A((Start)) --> B["Owner opens the restaurant dashboard"]
	B --> C["Owner selects Feature this item"]
	C --> D{"Subscription Active?"}
	D -->|No| E["Reject request and explain that Active Premium is required"]
	E --> Z((End))
	D -->|Yes| F{"Selected item exists and belongs to the owner's restaurant?"}
	F -->|No| G["Ask owner to choose a valid menu item"]
	G --> Z
	F -->|Yes| H{"Selected item Available?"}
	H -->|No| I["Ask owner to choose an Available menu item"]
	I --> Z
	H -->|Yes| J["Save item in the restaurant featured-item slot"]
	J --> K{"Database save successful?"}
	K -->|No| L["Display featured-item update error"]
	L --> Z
	K -->|Yes| M["Redirect to dashboard and display 'Featured menu item saved.'"]
	M --> Z
```

## UC-F2 View a Featured Item

```mermaid
flowchart TD
	A((Start)) --> B["Owner opens or refreshes the restaurant dashboard"]
	B --> C["Load restaurant, subscription, featured item, and menu items"]
	C --> D{"Featured item exists?"}
	D -->|No| E["Display menu without a featured-item section"]
	E --> F{"Owner has menu items?"}
	F -->|No| G["Display 'You have not added menu items yet.'"]
	G --> Z((End))
	F -->|Yes| Z
	D -->|Yes| H["Display Your featured item with name and category"]
	H --> I{"Subscription Active and item Available?"}
	I -->|Yes| J["Indicate that the item is publicly featured"]
	I -->|No| K["Explain that the item is not currently shown in the public Featured section"]
	J --> L["Mark the matching menu item as Featured"]
	K --> L
	L --> Z
```

## UC-F3 Change or Edit a Featured Item

```mermaid
flowchart TD
	A((Start)) --> B["Owner selects Replace featured item"]
	B --> C{"Subscription Active?"}
	C -->|No| D["Reject replacement and explain that Active Premium is required"]
	D --> Z((End))
	C -->|Yes| E{"Replacement item exists and belongs to owner's restaurant?"}
	E -->|No| F["Ask owner to choose a valid menu item"]
	F --> Z
	E -->|Yes| G{"Replacement item Available?"}
	G -->|No| H["Ask owner to choose an Available menu item"]
	H --> Z
	G -->|Yes| I["Replace the current item in the featured-item slot"]
	I --> J["Update the featured timestamp"]
	J --> K{"Database update successful?"}
	K -->|No| L["Display featured-item update error and reload current selection"]
	L --> Z
	K -->|Yes| M["Redirect to dashboard and display 'Featured menu item saved.'"]
	M --> Z
```

## UC-F4 Un-feature a Menu Item

```mermaid
flowchart TD
	A((Start)) --> B["Owner selects Remove feature"]
	B --> C{"Valid CSRF token?"}
	C -->|No| D["Reject request"]
	D --> Z((End))
	C -->|Yes| E["Delete the restaurant featured-item record"]
	E --> F{"Database deletion successful?"}
	F -->|No| G["Display featured-item removal error and reload current selection"]
	G --> Z
	F -->|Yes| H["Redirect to restaurant dashboard"]
	H --> I["Display 'Featured menu item removed.'"]
	I --> J["Remove the public featured designation"]
	J --> Z
