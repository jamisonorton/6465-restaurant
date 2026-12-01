<?php

// Check whether a user follows a restaurant.
function isFollowingRestaurant(PDO $pdo, int $userId, int $restaurantId): bool
{
    $sql = 'SELECT 1 FROM restaurant_follows
            WHERE user_id = :user_id
            AND restaurant_id = :restaurant_id';

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'user_id' => $userId,
        'restaurant_id' => $restaurantId
    ]);

    return (bool) $statement->fetchColumn();
}

// Follow a restaurant without creating duplicates.
function followRestaurant(PDO $pdo, int $userId, int $restaurantId): void
{
    $sql = 'INSERT INTO restaurant_follows
            (user_id, restaurant_id)
            VALUES (:user_id, :restaurant_id)
            ON CONFLICT(user_id, restaurant_id) DO NOTHING';

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'user_id' => $userId,
        'restaurant_id' => $restaurantId
    ]);
}

// Remove a restaurant from the user's followed list.
function unfollowRestaurant(PDO $pdo, int $userId, int $restaurantId): void
{
    $sql = 'DELETE FROM restaurant_follows
            WHERE user_id = :user_id
            AND restaurant_id = :restaurant_id';

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'user_id' => $userId,
        'restaurant_id' => $restaurantId
    ]);
}

// Retrieve restaurants followed by a specific user.
function listFollowedRestaurants(PDO $pdo, int $userId): array
{
    $sql = 'SELECT r.restaurant_id, r.name, r.cuisine,
                   f.followed_at
            FROM restaurant_follows AS f
            JOIN restaurants AS r
                ON r.restaurant_id = f.restaurant_id
            WHERE f.user_id = :user_id
            ORDER BY r.name';

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'user_id' => $userId
    ]);

    return $statement->fetchAll();
}