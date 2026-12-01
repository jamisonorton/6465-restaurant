<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/followPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);

requireRole($user, ['user']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Invalid request method.');
}

verifyCsrfToken($_POST);

$userId = (int) $user['user_id'];

$restaurantId = filter_input(
    INPUT_POST,
    'restaurant_id',
    FILTER_VALIDATE_INT
);

$action = $_POST['action'] ?? '';

if (!$restaurantId || $restaurantId < 1) {
    http_response_code(400);
    exit('Invalid restaurant ID.');
}

if (!in_array($action, ['follow', 'unfollow'], true)) {
    http_response_code(400);
    exit('Invalid action.');
}

$statement = $pdo->prepare(
    'SELECT restaurant_id FROM restaurants
     WHERE restaurant_id = :restaurant_id'
);

$statement->execute([
    'restaurant_id' => $restaurantId
]);

if (!$statement->fetch()) {
    http_response_code(404);
    exit('Restaurant not found.');
}

try {
    if ($action === 'follow') {
        followRestaurant($pdo, $userId, $restaurantId);
    } else {
        unfollowRestaurant($pdo, $userId, $restaurantId);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Unable to update followed restaurants.');
}

header('Location: view.php?id=' . $restaurantId, true, 303);
exit;