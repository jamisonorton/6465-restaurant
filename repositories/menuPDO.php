<?php

function listMenuItemsForRestaurant(PDO $pdo, int $restaurantId, bool $includeArchived = false): array
{
    $statement = $pdo->prepare(
        'SELECT m.item_id, m.restaurant_id, m.item_name, m.category, m.price,
                m.description, m.status, COUNT(v.review_id) AS review_count,
                AVG(v.rating) AS average_rating
         FROM menu_items AS m
         LEFT JOIN reviews AS v ON v.item_id = m.item_id
         WHERE m.restaurant_id = :restaurant_id
           AND (:include_archived = 1 OR m.status = :available_status)
         GROUP BY m.item_id, m.restaurant_id, m.item_name, m.category,
                  m.price, m.description, m.status
         ORDER BY m.item_id'
    );
    $statement->execute([
        'restaurant_id' => $restaurantId,
        'include_archived' => $includeArchived ? 1 : 0,
        'available_status' => 'Available',
    ]);

    return $statement->fetchAll();
}

function findMenuItemById(PDO $pdo, int $itemId): ?array
{
    $statement = $pdo->prepare(
        'SELECT m.item_id, m.restaurant_id, m.item_name, m.category, m.price,
                m.description, m.status, r.name AS restaurant_name,
                r.status AS restaurant_status
         FROM menu_items AS m
         JOIN restaurants AS r ON r.restaurant_id = m.restaurant_id
         WHERE m.item_id = :item_id'
    );
    $statement->execute(['item_id' => $itemId]);
    $item = $statement->fetch();

    return $item === false ? null : $item;
}

function createMenuItem(PDO $pdo, int $restaurantId, array $item): int
{
    $statement = $pdo->prepare(
        'INSERT INTO menu_items (restaurant_id, item_name, category, price, description, status)
         VALUES (:restaurant_id, :item_name, :category, :price, :description, :status)'
    );
    $statement->execute([
        'restaurant_id' => $restaurantId,
        'item_name' => $item['item_name'],
        'category' => $item['category'],
        'price' => $item['price'],
        'description' => $item['description'],
        'status' => 'Available',
    ]);

    return (int) $pdo->lastInsertId();
}

function updateMenuItem(PDO $pdo, int $itemId, array $item): void
{
    $statement = $pdo->prepare(
        'UPDATE menu_items
         SET item_name = :item_name,
             category = :category,
             price = :price,
             description = :description
         WHERE item_id = :item_id'
    );
    $statement->execute([
        'item_name' => $item['item_name'],
        'category' => $item['category'],
        'price' => $item['price'],
        'description' => $item['description'],
        'item_id' => $itemId,
    ]);
}

function updateMenuItemStatus(PDO $pdo, int $itemId, string $status): void
{
    if (!in_array($status, ['Available', 'Archived'], true)) {
        throw new InvalidArgumentException('Invalid menu item status.');
    }

    $statement = $pdo->prepare(
        'UPDATE menu_items SET status = :status WHERE item_id = :item_id'
    );
    $statement->execute([
        'status' => $status,
        'item_id' => $itemId,
    ]);
}

function listReviewsForMenuItem(PDO $pdo, int $itemId): array
{
    $statement = $pdo->prepare(
        'SELECT v.review_id, v.user_id, v.rating, v.review_text, v.created_at,
                u.username
         FROM reviews AS v
         JOIN users AS u ON u.user_id = v.user_id
         WHERE v.item_id = :item_id
         ORDER BY v.created_at DESC, v.review_id DESC'
    );
    $statement->execute(['item_id' => $itemId]);

    return $statement->fetchAll();
}

function getMenuItemVoteSummary(PDO $pdo, int $itemId, int $userId): array
{
    $statement = $pdo->prepare(
        "SELECT COUNT(CASE WHEN reaction = 'like' THEN 1 END) AS likes,
                COUNT(CASE WHEN reaction = 'dislike' THEN 1 END) AS dislikes,
                MAX(CASE WHEN user_id = :user_id THEN reaction END) AS current_vote
         FROM menu_item_votes
         WHERE item_id = :item_id"
    );
    $statement->execute([
        'user_id' => $userId,
        'item_id' => $itemId,
    ]);
    $summary = $statement->fetch();

    return [
        'likes' => (int) ($summary['likes'] ?? 0),
        'dislikes' => (int) ($summary['dislikes'] ?? 0),
        'current_vote' => $summary['current_vote'] ?? null,
    ];
}

function toggleMenuItemVote(PDO $pdo, int $itemId, int $userId, string $reaction): void
{
    if (!in_array($reaction, ['like', 'dislike'], true)) {
        throw new InvalidArgumentException('Invalid dish reaction.');
    }

    $findVote = $pdo->prepare(
        'SELECT reaction FROM menu_item_votes WHERE item_id = :item_id AND user_id = :user_id'
    );
    $findVote->execute(['item_id' => $itemId, 'user_id' => $userId]);
    $existingReaction = $findVote->fetchColumn();

    if ($existingReaction === $reaction) {
        $deleteVote = $pdo->prepare(
            'DELETE FROM menu_item_votes WHERE item_id = :item_id AND user_id = :user_id'
        );
        $deleteVote->execute(['item_id' => $itemId, 'user_id' => $userId]);
        return;
    }

    $saveVote = $pdo->prepare(
        'INSERT INTO menu_item_votes (item_id, user_id, reaction)
         VALUES (:item_id, :user_id, :reaction)
         ON CONFLICT (item_id, user_id) DO UPDATE SET
             reaction = excluded.reaction,
             updated_at = CURRENT_TIMESTAMP'
    );
    $saveVote->execute([
        'item_id' => $itemId,
        'user_id' => $userId,
        'reaction' => $reaction,
    ]);
}

function listMenuSearchCategories(PDO $pdo): array
{
    $statement = $pdo->prepare(
        'SELECT category
         FROM (
             SELECT r.cuisine AS category
             FROM restaurants AS r
             WHERE r.status = :restaurant_status
             UNION
             SELECT m.category AS category
             FROM menu_items AS m
             JOIN restaurants AS r ON r.restaurant_id = m.restaurant_id
             WHERE r.status = :menu_restaurant_status AND m.status = :menu_status
         )
         WHERE trim(category) <> \'\'
         ORDER BY category COLLATE NOCASE'
    );
    $statement->execute([
        'restaurant_status' => 'Active',
        'menu_restaurant_status' => 'Active',
        'menu_status' => 'Available',
    ]);

    return array_column($statement->fetchAll(), 'category');
}

function searchRestaurants(PDO $pdo, string $query, string $location, string $category): array
{
    $conditions = ["r.status = 'Active'"];
    $parameters = [];

    if ($query !== '') {
        $conditions[] = '(r.name LIKE :restaurant_name OR r.cuisine LIKE :restaurant_cuisine OR r.description LIKE :restaurant_description)';
        $pattern = '%' . $query . '%';
        $parameters['restaurant_name'] = $pattern;
        $parameters['restaurant_cuisine'] = $pattern;
        $parameters['restaurant_description'] = $pattern;
    }
    if ($location !== '') {
        $conditions[] = 'r.address LIKE :location';
        $parameters['location'] = '%' . $location . '%';
    }
    if ($category !== '') {
        $conditions[] = '(r.cuisine = :restaurant_category OR EXISTS (
            SELECT 1 FROM menu_items AS m
            WHERE m.restaurant_id = r.restaurant_id
              AND m.status = :available_status
              AND m.category = :item_category
        ))';
        $parameters['restaurant_category'] = $category;
        $parameters['available_status'] = 'Available';
        $parameters['item_category'] = $category;
    }

    $statement = $pdo->prepare(
        'SELECT r.restaurant_id, r.name, r.cuisine, r.address
         FROM restaurants AS r
         WHERE ' . implode(' AND ', $conditions) . '
         ORDER BY r.name COLLATE NOCASE'
    );
    $statement->execute($parameters);

    return $statement->fetchAll();
}

function searchMenuItems(PDO $pdo, string $query, string $location, string $category): array
{
    $conditions = ["r.status = 'Active'", "m.status = 'Available'"];
    $parameters = [];

    if ($query !== '') {
        $conditions[] = '(m.item_name LIKE :item_name OR m.description LIKE :item_description)';
        $pattern = '%' . $query . '%';
        $parameters['item_name'] = $pattern;
        $parameters['item_description'] = $pattern;
    }
    if ($location !== '') {
        $conditions[] = 'r.address LIKE :location';
        $parameters['location'] = '%' . $location . '%';
    }
    if ($category !== '') {
        $conditions[] = '(m.category = :item_category OR r.cuisine = :restaurant_category)';
        $parameters['item_category'] = $category;
        $parameters['restaurant_category'] = $category;
    }

    $statement = $pdo->prepare(
        'SELECT m.item_id, m.restaurant_id, m.item_name, m.category, m.price,
                r.name AS restaurant_name
         FROM menu_items AS m
         JOIN restaurants AS r ON r.restaurant_id = m.restaurant_id
         WHERE ' . implode(' AND ', $conditions) . '
         ORDER BY r.name COLLATE NOCASE, m.item_name COLLATE NOCASE'
    );
    $statement->execute($parameters);

    return $statement->fetchAll();
}

function findFeaturedMenuItem(PDO $pdo, int $restaurantId): ?array
{
    $statement = $pdo->prepare(
        'SELECT f.restaurant_id, f.item_id, f.featured_at,
                m.item_name, m.category, m.price, m.description, m.status
         FROM restaurant_featured_items AS f
         JOIN menu_items AS m ON m.item_id = f.item_id
         WHERE f.restaurant_id = :restaurant_id'
    );
    $statement->execute(['restaurant_id' => $restaurantId]);
    $featured = $statement->fetch();

    return $featured === false ? null : $featured;
}

function setFeaturedMenuItem(PDO $pdo, int $restaurantId, int $itemId): void
{
    $statement = $pdo->prepare(
        'INSERT INTO restaurant_featured_items (restaurant_id, item_id)
         VALUES (:restaurant_id, :item_id)
         ON CONFLICT (restaurant_id) DO UPDATE SET
             item_id = excluded.item_id,
             featured_at = CURRENT_TIMESTAMP'
    );
    $statement->execute([
        'restaurant_id' => $restaurantId,
        'item_id' => $itemId,
    ]);
}

function clearFeaturedMenuItem(PDO $pdo, int $restaurantId): void
{
    $statement = $pdo->prepare(
        'DELETE FROM restaurant_featured_items WHERE restaurant_id = :restaurant_id'
    );
    $statement->execute(['restaurant_id' => $restaurantId]);
}

function listFeaturedMenuItems(PDO $pdo): array
{
    $statement = $pdo->prepare(
        'SELECT r.restaurant_id, r.name AS restaurant_name,
                m.item_id, m.item_name, m.category, m.price,
                COUNT(v.review_id) AS review_count, AVG(v.rating) AS average_rating,
                f.featured_at
         FROM restaurant_featured_items AS f
         JOIN restaurants AS r ON r.restaurant_id = f.restaurant_id
         JOIN menu_items AS m ON m.item_id = f.item_id
         JOIN restaurant_subscriptions AS s ON s.restaurant_id = r.restaurant_id
         LEFT JOIN reviews AS v ON v.item_id = m.item_id
         WHERE r.status = :restaurant_status
           AND m.status = :item_status
           AND s.status = :subscription_status
         GROUP BY r.restaurant_id, r.name, m.item_id, m.item_name,
                  m.category, m.price, f.featured_at
         ORDER BY f.featured_at DESC, r.name COLLATE NOCASE'
    );
    $statement->execute([
        'restaurant_status' => 'Active',
        'item_status' => 'Available',
        'subscription_status' => 'Active',
    ]);

    return $statement->fetchAll();
}
