-- Craving Index: run against a new database from the repository root:
-- sqlite3 -bail database/craving-index.db < database/setup-database.sql
-- This creates tables only. Sample data will be loaded separately.
-- IF NOT EXISTS does not migrate an existing table to a newer definition.

PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

CREATE TABLE IF NOT EXISTS users (
    user_id INTEGER PRIMARY KEY,
    username TEXT NOT NULL COLLATE NOCASE UNIQUE
        CHECK (length(trim(username)) > 0),
    email TEXT NOT NULL COLLATE NOCASE UNIQUE
        CHECK (length(trim(email)) > 0),
    password_hash TEXT NOT NULL CHECK (length(password_hash) > 0),
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('admin', 'user')),
    status TEXT NOT NULL DEFAULT 'Active'
        CHECK (status IN ('Active', 'Inactive')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS restaurants (
    restaurant_id INTEGER PRIMARY KEY,
    name TEXT NOT NULL CHECK (length(trim(name)) > 0),
    cuisine TEXT NOT NULL CHECK (length(trim(cuisine)) > 0),
    address TEXT NOT NULL CHECK (length(trim(address)) > 0),
    phone TEXT,
    description TEXT,
    status TEXT NOT NULL DEFAULT 'Active'
        CHECK (status IN ('Active', 'Archived')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Restaurant owner accounts use the existing user login table and are linked
-- to one restaurant here. One restaurant has one demo owner account.
CREATE TABLE IF NOT EXISTS restaurant_accounts (
    user_id INTEGER PRIMARY KEY,
    restaurant_id INTEGER NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS restaurant_subscriptions (
    subscription_id INTEGER PRIMARY KEY,
    restaurant_id INTEGER NOT NULL UNIQUE,
    status TEXT NOT NULL DEFAULT 'Active'
        CHECK (status IN ('Active', 'Cancelled')),
    monthly_amount NUMERIC NOT NULL
        CHECK (typeof(monthly_amount) IN ('integer', 'real') AND monthly_amount >= 0),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id)
        ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS menu_items (
    item_id INTEGER PRIMARY KEY,
    restaurant_id INTEGER NOT NULL,
    item_name TEXT NOT NULL CHECK (length(trim(item_name)) > 0),
    category TEXT NOT NULL CHECK (length(trim(category)) > 0),
    price NUMERIC NOT NULL
        CHECK (typeof(price) IN ('integer', 'real') AND price >= 0),
    description TEXT,
    status TEXT NOT NULL DEFAULT 'Available'
        CHECK (status IN ('Available', 'Archived')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id)
        ON DELETE RESTRICT
);

-- One featured menu item slot per restaurant. Application code verifies that
-- the selected item belongs to the restaurant and the subscription is active.
CREATE TABLE IF NOT EXISTS restaurant_featured_items (
    restaurant_id INTEGER PRIMARY KEY,
    item_id INTEGER NOT NULL UNIQUE,
    featured_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id)
        ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES menu_items(item_id)
        ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reviews (
    review_id INTEGER PRIMARY KEY,
    item_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    rating INTEGER NOT NULL
        CHECK (typeof(rating) = 'integer' AND rating BETWEEN 1 AND 5),
    review_text TEXT NOT NULL CHECK (length(trim(review_text)) > 0),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES menu_items(item_id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT
);

-- A customer can keep one like or dislike per dish and change or remove it.
CREATE TABLE IF NOT EXISTS menu_item_votes (
    item_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    reaction TEXT NOT NULL CHECK (reaction IN ('like', 'dislike')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (item_id, user_id),
    FOREIGN KEY (item_id) REFERENCES menu_items(item_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS restaurant_follows (
    follow_id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL,
    restaurant_id INTEGER NOT NULL,
    followed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, restaurant_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(restaurant_id)
        ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_menu_items_restaurant
    ON menu_items(restaurant_id);
CREATE INDEX IF NOT EXISTS idx_reviews_item ON reviews(item_id);
CREATE INDEX IF NOT EXISTS idx_reviews_user ON reviews(user_id);
CREATE INDEX IF NOT EXISTS idx_menu_item_votes_user ON menu_item_votes(user_id);
CREATE INDEX IF NOT EXISTS idx_follows_restaurant
    ON restaurant_follows(restaurant_id);
CREATE INDEX IF NOT EXISTS idx_restaurant_accounts_restaurant
    ON restaurant_accounts(restaurant_id);

COMMIT;
