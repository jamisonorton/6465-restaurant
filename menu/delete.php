<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/menuPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['admin', 'restaurant']);
$isRestaurantAccount = $user['role'] === 'restaurant';
$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$itemId || $itemId < 1) {
    http_response_code(400);
    exit('A valid menu item ID is required.');
}
$item = findMenuItemById($pdo, $itemId);
if (!$item) {
    http_response_code(404);
    exit('Menu item not found.');
}
$restaurantId = (int) $item['restaurant_id'];
requireRestaurantOrAdminForMenu($user, $restaurantId);
$isArchived = $item['status'] === 'Archived';
$menuReturnUrl = $isRestaurantAccount ? '/restaurant/index.php' : 'index.php?restaurant_id=' . $restaurantId;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $expectedAction = $isArchived ? 'restore' : 'archive';
    if (($_POST['action'] ?? '') !== $expectedAction) {
        http_response_code(400);
        exit('Invalid menu item action.');
    }

    try {
        updateMenuItemStatus($pdo, $itemId, $isArchived ? 'Available' : 'Archived');
        header('Location: ' . ($isRestaurantAccount
            ? '/restaurant/index.php?menu_updated=' . $expectedAction
            : 'index.php?restaurant_id=' . $restaurantId . '&updated=' . $expectedAction), true, 303);
        exit;
    } catch (Throwable $error) {
        error_log((string) $error);
        http_response_code(500);
        exit('The menu item status could not be changed. Please try again later.');
    }
}

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main class="page-container">
    <a class="back-link" href="<?= $h($menuReturnUrl) ?>">&larr; Back to Menu</a>
    <div class="page-heading">
        <div>
            <h1><?= $isArchived ? 'Restore Menu Item' : 'Archive Menu Item' ?></h1>
            <p class="subtitle"><?= $h((string) $item['item_name']) ?> · <?= $h((string) $item['restaurant_name']) ?></p>
        </div>
    </div>
    <hr class="section-divider">
    <p>
        <?= $isArchived
            ? 'Restoring this menu item will make it available on the restaurant menu again.'
            : 'Archiving this menu item hides it from the restaurant menu while preserving its historical reviews.' ?>
    </p>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
        <div class="form-actions">
            <button class="button button-primary" type="submit" name="action" value="<?= $isArchived ? 'restore' : 'archive' ?>">
                <?= $isArchived ? 'Restore Menu Item' : 'Confirm Archive' ?>
            </button>
            <a class="button" href="<?= $h($menuReturnUrl) ?>">Cancel</a>
        </div>
    </form>
</main>
</body>
</html>
