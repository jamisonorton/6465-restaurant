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
