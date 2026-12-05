<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/menuPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['user']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Use the dish page to submit a vote.');
}
verifyCsrfToken($_POST);

$itemIdValue = isset($_POST['item_id']) && is_string($_POST['item_id']) ? $_POST['item_id'] : '';
$itemId = ctype_digit($itemIdValue) ? (int) $itemIdValue : 0;
$reaction = isset($_POST['reaction']) && is_string($_POST['reaction']) ? $_POST['reaction'] : '';
if ($itemId < 1 || !in_array($reaction, ['like', 'dislike'], true)) {
    http_response_code(400);
    exit('A valid dish and vote are required.');
}

try {
    $item = findMenuItemById($pdo, $itemId);
    if (!$item || $item['status'] !== 'Available' || $item['restaurant_status'] !== 'Active') {
        http_response_code(404);
        exit('Menu item not found.');
    }

    toggleMenuItemVote($pdo, $itemId, (int) $user['user_id'], $reaction);
    header('Location: /menu/view.php?id=' . $itemId . '&vote=updated', true, 303);
    exit;
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('Your vote could not be saved. Please try again later.');
}
