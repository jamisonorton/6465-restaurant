# Restaurant Menu Management Activity Diagrams

These diagrams describe the current administrator menu management behavior.
Form submissions are persisted in SQLite and protected with CSRF tokens.

## UC-M1 Create Menu Item

```mermaid
flowchart TD
    A((Start)) --> B["Administrator selects Add Menu Item"]
    B --> C["System verifies administrator authorization"]
    C --> D["System loads target restaurant"]
    D --> E{"Restaurant exists?"}
    E -->|No| F["Display valid-ID or not-found error"]
    F --> Z((End))
    E -->|Yes| G["Display empty item form"]
    G --> H["Administrator enters item name, category, price, and description"]
    H --> I{"Administrator action?"}
    I -->|Cancel| J["Return to restaurant menu without saving"]
    J --> Z
    I -->|Add Menu Item| K["System validates CSRF token"]
    K --> L{"CSRF token valid?"}
    L -->|No| M["Reject request"]
    M --> Z
    L -->|Yes| N["Validate required fields, text lengths, and price"]
    N --> O{"Information valid?"}
    O -->|No| P["Display validation errors"]
    P --> H
    O -->|Yes| Q["Insert Available menu item in SQLite"]
    Q --> R{"Save successful?"}
    R -->|No| S["Display save error and retain form values"]
    S --> H
    R -->|Yes| T["Redirect to item details"]
    T --> Z
```

## UC-M2 View Menu Items and Item Feedback

```mermaid
flowchart TD
    A((Start)) --> B["Administrator opens restaurant menu"]
    B --> C["System loads restaurant and menu items"]
    C --> D{"Restaurant and menu load successfully?"}
    D -->|No| E["Display load or not-found error"]
    E --> Z((End))
    D -->|Yes| F{"Any menu items exist?"}
    F -->|No| G["Display no-menu-items message"]
    G --> Z
    F -->|Yes| H["Display Available and Archived items"]
    H --> I["Show name, category, price, status, average rating, and actions"]
    I --> J["Administrator selects View"]
    J --> K{"Menu item exists?"}
    K -->|No| L["Display menu-item not-found error"]
    L --> Z
    K -->|Yes| M["Load item details, reviews, and dish-vote totals"]
    M --> N["Calculate average rating and review count"]
    N --> O["Display item details and guest feedback"]
    O --> P{"Administrator action?"}
    P -->|Edit| Q["Continue to UC-M3 Update Menu Item"]
    P -->|Archive or Restore| R["Continue to UC-M4 Archive or Restore Menu Item"]
    P -->|Back to Menu| S["Return to restaurant menu"]
    Q --> Z
    R --> Z
    S --> Z
```

## UC-M3 Update Menu Item

```mermaid
flowchart TD
    A((Start)) --> B["Administrator selects Edit"]
    B --> C["System validates administrator authorization"]
    C --> D["System loads the menu item"]
    D --> E{"Item exists?"}
    E -->|No| F["Display valid-ID or not-found error"]
    F --> Z((End))
    E -->|Yes| G["Display prefilled item form"]
    G --> H["Administrator modifies item fields"]
    H --> I{"Administrator action?"}
    I -->|Cancel| J["Return without saving"]
    J --> Z
    I -->|Save Changes| K["System validates CSRF token"]
    K --> L{"CSRF token valid?"}
    L -->|No| M["Reject request"]
    M --> Z
    L -->|Yes| N["Validate required fields, text lengths, and price"]
    N --> O{"Information valid?"}
    O -->|No| P["Display validation errors"]
    P --> H
    O -->|Yes| Q["Update menu_items record in SQLite"]
    Q --> R{"Update successful?"}
    R -->|No| S["Display update error"]
    S --> H
    R -->|Yes| T["Redirect to item details"]
    T --> Z
```

## UC-M4 Archive or Restore Menu Item

```mermaid
flowchart TD
    A((Start)) --> B["Administrator selects Archive or Restore"]
    B --> C["System validates administrator authorization"]
    C --> D["System loads the menu item"]
    D --> E{"Item exists?"}
    E -->|No| F["Display valid-ID or not-found error"]
    F --> Z((End))
    E -->|Yes| G{"Item is currently Available or Archived?"}
    G -->|Available| H["Display archive confirmation and preservation notice"]
    G -->|Archived| I["Display restore confirmation"]
    H --> J{"Administrator action?"}
    I --> J
    J -->|Cancel| K["Return to menu without changing status"]
    K --> Z
    J -->|Confirm| L["System validates CSRF token"]
    L --> M{"CSRF token valid?"}
    M -->|No| N["Reject request"]
    N --> Z
    M -->|Yes| O{"Submitted action matches current status?"}
    O -->|No| P["Reject invalid action"]
    P --> Z
    O -->|Yes| Q["Update menu item status in SQLite"]
    Q --> R{"Status update successful?"}
    R -->|No| S["Display status-update error"]
    S --> Z
    R -->|Yes| T{"New status?"}
    T -->|Available| U["Restore item for public menu access"]
    T -->|Archived| V["Hide item from public menu"]
    U --> W["Redirect and confirm restore"]
    V --> W
    W --> Z
```
