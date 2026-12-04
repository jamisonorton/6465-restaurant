<?php

function listRestaurantSubscriptions(PDO $pdo): array
{
    $statement = $pdo->prepare(
        'SELECT s.subscription_id, s.restaurant_id, s.status, s.monthly_amount,
                s.updated_at, r.name AS restaurant_name
         FROM restaurant_subscriptions AS s
         JOIN restaurants AS r ON r.restaurant_id = s.restaurant_id
         ORDER BY CASE s.status WHEN \'Active\' THEN 0 ELSE 1 END,
                  r.name COLLATE NOCASE'
    );
    $statement->execute();

    return $statement->fetchAll();
}

function listSubscriptionRestaurants(PDO $pdo): array
{
    $statement = $pdo->prepare(
        'SELECT restaurant_id, name, status
         FROM restaurants
         ORDER BY name COLLATE NOCASE'
    );
    $statement->execute();

    return $statement->fetchAll();
}

function findRestaurantSubscription(PDO $pdo, int $restaurantId): ?array
{
    $statement = $pdo->prepare(
        'SELECT subscription_id, restaurant_id, status, monthly_amount, updated_at
         FROM restaurant_subscriptions
         WHERE restaurant_id = :restaurant_id'
    );
    $statement->execute(['restaurant_id' => $restaurantId]);
    $subscription = $statement->fetch();

    return $subscription === false ? null : $subscription;
}

function saveRestaurantSubscription(PDO $pdo, int $restaurantId, string $status, string $monthlyAmount): void
{
    if (!in_array($status, ['Active', 'Cancelled'], true)) {
        throw new InvalidArgumentException('Invalid subscription status.');
    }

    $statement = $pdo->prepare(
        'INSERT INTO restaurant_subscriptions (restaurant_id, status, monthly_amount)
         VALUES (:restaurant_id, :status, :monthly_amount)
         ON CONFLICT (restaurant_id) DO UPDATE SET
             status = excluded.status,
             monthly_amount = excluded.monthly_amount,
             updated_at = CURRENT_TIMESTAMP'
    );
    $statement->execute([
        'restaurant_id' => $restaurantId,
        'status' => $status,
        'monthly_amount' => $monthlyAmount,
    ]);
}
