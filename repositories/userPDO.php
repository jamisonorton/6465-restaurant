<?php

function findUserById(PDO $pdo, int $userId): ?array
{
    $statement = $pdo->prepare(
        'SELECT user_id, username, email, role, status
         FROM users
         WHERE user_id = :user_id'
    );
    $statement->execute(['user_id' => $userId]);
    $user = $statement->fetch();

    return $user === false ? null : $user;
}

function findUserByLogin(PDO $pdo, string $login): ?array
{
    $statement = $pdo->prepare(
        'SELECT user_id, username, email, password_hash, role, status
         FROM users
         WHERE email = :email OR username = :username
         LIMIT 1'
    );
    $normalizedLogin = trim($login);
    $statement->execute([
        'email' => $normalizedLogin,
        'username' => $normalizedLogin,
    ]);
    $user = $statement->fetch();

    return $user === false ? null : $user;
}

function updateUserPasswordHash(PDO $pdo, int $userId, string $passwordHash): void
{
    $statement = $pdo->prepare(
        'UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id'
    );
    $statement->execute([
        'password_hash' => $passwordHash,
        'user_id' => $userId,
    ]);
}

function findReviewById(PDO $pdo, int $reviewId): ?array
{
    $statement = $pdo->prepare(
        'SELECT review_id, item_id, user_id, rating, review_text
         FROM reviews
         WHERE review_id = :review_id'
    );
    $statement->execute(['review_id' => $reviewId]);
    $review = $statement->fetch();

    return $review === false ? null : $review;
}