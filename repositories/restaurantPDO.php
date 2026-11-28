<?php

// Includes active and archived restaurants for administrator management.
// Each review contributes once to the average, including historical reviews
// on archived dishes. Restaurants without reviews have a NULL average.
function listRestaurantsWithRatings(PDO $pdo): array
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
        GROUP BY r.restaurant_id, r.name, r.cuisine, r.status
        ORDER BY r.restaurant_id
    ';

    $statement = $pdo->prepare($sql);
    $statement->execute();

    return $statement->fetchAll();
}
