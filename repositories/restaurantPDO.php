<?php

// Public listings include active restaurants; administrators can include
// archived records. Restaurants without reviews have a NULL average.
function listRestaurantsWithRatings(PDO $pdo, bool $includeArchived = false): array
{
    $sql = '
        SELECT
            r.restaurant_id,
            r.name,
            r.cuisine,
            r.status,
            COUNT(DISTINCT m.item_id) AS menu_item_count,
            COUNT(v.review_id) AS review_count,
            AVG(v.rating) AS average_rating
        FROM restaurants AS r
        LEFT JOIN menu_items AS m
            ON m.restaurant_id = r.restaurant_id
        LEFT JOIN reviews AS v
            ON v.item_id = m.item_id
        WHERE (:include_archived = 1 OR r.status = :active_status)
        GROUP BY r.restaurant_id, r.name, r.cuisine, r.status
        ORDER BY r.restaurant_id
    ';

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'include_archived' => $includeArchived ? 1 : 0,
        'active_status' => 'Active',
    ]);

    return $statement->fetchAll();
}

function findRestaurantById(PDO $pdo, int $restaurantId): ?array
{
    $statement = $pdo->prepare(
        'SELECT restaurant_id, name, cuisine, address, phone, description, status
         FROM restaurants
         WHERE restaurant_id = :restaurant_id'
    );
    $statement->execute(['restaurant_id' => $restaurantId]);
    $restaurant = $statement->fetch();

    return $restaurant === false ? null : $restaurant;
}

function createRestaurant(PDO $pdo, array $restaurant): int
{
    $statement = $pdo->prepare(
        'INSERT INTO restaurants (name, cuisine, address, phone, description, status)
         VALUES (:name, :cuisine, :address, :phone, :description, :status)'
    );
    $statement->execute([
        'name' => $restaurant['name'],
        'cuisine' => $restaurant['cuisine'],
        'address' => $restaurant['address'],
        'phone' => $restaurant['phone'],
        'description' => $restaurant['description'],
        'status' => $restaurant['status'],
    ]);

    return (int) $pdo->lastInsertId();
}

function updateRestaurant(PDO $pdo, int $restaurantId, array $restaurant): void
{
    $statement = $pdo->prepare(
        'UPDATE restaurants
         SET name = :name,
             cuisine = :cuisine,
             address = :address,
             phone = :phone,
             description = :description,
             status = :status
         WHERE restaurant_id = :restaurant_id'
    );
    $statement->execute([
        'name' => $restaurant['name'],
        'cuisine' => $restaurant['cuisine'],
        'address' => $restaurant['address'],
        'phone' => $restaurant['phone'],
        'description' => $restaurant['description'],
        'status' => $restaurant['status'],
        'restaurant_id' => $restaurantId,
    ]);
}

function updateRestaurantStatus(PDO $pdo, int $restaurantId, string $status): void
{
    if (!in_array($status, ['Active', 'Archived'], true)) {
        throw new InvalidArgumentException('Invalid restaurant status.');
    }

    $statement = $pdo->prepare(
        'UPDATE restaurants SET status = :status WHERE restaurant_id = :restaurant_id'
    );
    $statement->execute([
        'status' => $status,
        'restaurant_id' => $restaurantId,
    ]);
}
