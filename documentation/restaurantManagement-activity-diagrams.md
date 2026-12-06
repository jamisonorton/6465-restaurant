# Restaurant Management Activity Diagrams

These diagrams describe the current administrator restaurant management behavior.
Form and status submissions are persisted in SQLite and protected with CSRF tokens.

## UC-R1 Create Restaurant

```mermaid
flowchart TD
    A((Start)) --> B["Administrator selects Add Restaurant"]
    B --> C["System verifies administrator authorization"]
    C --> D["System displays empty form with Active selected"]
    D --> E["Administrator enters restaurant information"]
    E --> F{"Administrator action?"}
    F -->|Cancel| G["Return to restaurant directory without saving"]
    G --> Z((End))
    F -->|Add Restaurant| H["System validates CSRF token"]
    H --> I{"CSRF token valid?"}
    I -->|No| J["Reject request"]
    J --> Z
    I -->|Yes| K["Validate required fields and text lengths"]
    K --> L{"Information valid?"}
    L -->|No| M["Display validation errors"]
    M --> E
    L -->|Yes| N["Insert restaurant profile in SQLite"]
    N --> O{"Save successful?"}
    O -->|No| P["Display save error and retain form values"]
    P --> E
    O -->|Yes| Q["Redirect to restaurant details"]
    Q --> Z
```

## UC-R2 View Restaurants and Restaurant Details

```mermaid
flowchart TD
    A((Start)) --> B["Administrator opens restaurant directory"]
    B --> C["System loads restaurants and aggregate counts"]
    C --> D{"Directory loaded successfully?"}
    D -->|No| E["Display directory load error"]
    E --> Z((End))
    D -->|Yes| F{"Any restaurants exist?"}
    F -->|No| G["Display empty-directory message"]
    G --> Z
    F -->|Yes| H["Display names, cuisines, statuses, totals, and ratings"]
    H --> I["Administrator selects View"]
    I --> J{"Valid restaurant ID and record exist?"}
    J -->|No| K["Display valid-ID or not-found error"]
    K --> Z
    J -->|Yes| L["Display restaurant profile and menu link"]
    L --> M{"Administrator action?"}
    M -->|Back to Restaurants| N["Return to restaurant directory"]
    M -->|Edit Restaurant| O["Continue to UC-R3 Update Restaurant"]
    M -->|Archive or Restore| P["Continue to UC-R4 Archive or Restore Restaurant"]
    N --> Z
    O --> Z
    P --> Z
```

## UC-R3 Update Restaurant

```mermaid
flowchart TD
    A((Start)) --> B["Administrator selects Edit"]
    B --> C["System validates administrator authorization"]
    C --> D["System loads restaurant profile"]
    D --> E{"Restaurant exists?"}
    E -->|No| F["Display valid-ID or not-found error"]
    F --> Z((End))
    E -->|Yes| G["Display prefilled restaurant form"]
    G --> H["Administrator modifies profile fields"]
    H --> I{"Administrator action?"}
    I -->|Cancel| J["Return to details without saving"]
    J --> Z
    I -->|Save Changes| K["System validates CSRF token"]
    K --> L{"CSRF token valid?"}
    L -->|No| M["Reject request"]
    M --> Z
    L -->|Yes| N["Validate required fields, text lengths, and status"]
    N --> O{"Information valid?"}
    O -->|No| P["Display validation errors"]
    P --> H
    O -->|Yes| Q["Update restaurant record in SQLite"]
    Q --> R{"Update successful?"}
    R -->|No| S["Display update error"]
    S --> H
    R -->|Yes| T["Redirect to updated details"]
    T --> Z
```

## UC-R4 Archive or Restore Restaurant

```mermaid
flowchart TD
    A((Start)) --> B["Administrator selects Archive or Restore"]
    B --> C["System validates administrator authorization"]
    C --> D["System loads restaurant"]
    D --> E{"Restaurant exists?"}
    E -->|No| F["Display valid-ID or not-found error"]
    F --> Z((End))
    E -->|Yes| G{"Restaurant is Active or Archived?"}
    G -->|Active| H["Display archive action and preservation notice"]
    G -->|Archived| I["Display restore action"]
    H --> J{"Administrator action?"}
    I --> J
    J -->|Cancel or no submission| K["Return without changing status"]
    K --> Z
    J -->|Confirm| L["System validates CSRF token"]
    L --> M{"CSRF token valid?"}
    M -->|No| N["Reject request"]
    N --> Z
    M -->|Yes| O{"Submitted action matches current status?"}
    O -->|No| P["Reject invalid action"]
    P --> Z
    O -->|Yes| Q["Update restaurant status in SQLite"]
    Q --> R{"Status update successful?"}
    R -->|No| S["Display status-update error"]
    S --> Z
    R -->|Yes| T{"New status?"}
    T -->|Active| U["Restore restaurant to public listings"]
    T -->|Archived| V["Hide restaurant from regular public listings"]
    U --> W["Redirect and confirm restored status"]
    V --> W
    W --> Z
```
