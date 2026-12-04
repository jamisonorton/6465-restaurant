<?php

function createReview(PDO $pdo, int $itemId, int $userId, int $rating, string $reviewText): void
{
    $statement = $pdo->prepare(
        'INSERT INTO reviews (item_id, user_id, rating, review_text)
         VALUES (:item_id, :user_id, :rating, :review_text)'
    );
    $statement->execute([
        'item_id' => $itemId,
        'user_id' => $userId,
        'rating' => $rating,
        'review_text' => $reviewText,
    ]);
}

function updateReview(PDO $pdo, int $reviewId, int $rating, string $reviewText): void
{
    $statement = $pdo->prepare(
        'UPDATE reviews
         SET rating = :rating, review_text = :review_text
         WHERE review_id = :review_id'
    );
    $statement->execute([
        'rating' => $rating,
        'review_text' => $reviewText,
        'review_id' => $reviewId,
    ]);
}

function deleteReview(PDO $pdo, int $reviewId): void
{
    $statement = $pdo->prepare('DELETE FROM reviews WHERE review_id = :review_id');
    $statement->execute(['review_id' => $reviewId]);
}
