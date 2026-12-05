<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/restaurantPDO.php';
require_once __DIR__ . '/../repositories/menuPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
$isRestaurantAccount = $user['role'] === 'restaurant';
requireRole($user, ['admin', 'restaurant']);
if ($isRestaurantAccount) {
    $restaurantId = (int) $user['restaurant_id'];
    if (isset($_GET['restaurant_id'])
        && (int) filter_input(INPUT_GET, 'restaurant_id', FILTER_VALIDATE_INT) !== $restaurantId) {
        http_response_code(403);
        exit('You are not authorized to manage this restaurant menu.');
    }
} else {
    $restaurantId = isset($_GET['restaurant_id']) ? filter_input(INPUT_GET, 'restaurant_id', FILTER_VALIDATE_INT) : 1;
}
if (!$restaurantId || $restaurantId < 1) {
    http_response_code(400);
    exit('A valid restaurant ID is required.');
}
$restaurant = findRestaurantById($pdo, $restaurantId);
if (!$restaurant) {
    http_response_code(404);
    exit('Restaurant not found.');
}
requireRestaurantOrAdminForMenu($user, (int) $restaurantId);
$menuReturnUrl = $isRestaurantAccount ? '/restaurant/index.php' : 'index.php?restaurant_id=' . $restaurantId;

$values = ['item_name' => '', 'category' => '', 'price' => '', 'description' => ''];
$errors = [];
$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    foreach ($values as $field => $_unused) {
        $value = $_POST[$field] ?? '';
        $values[$field] = is_string($value) ? trim($value) : '';
    }

    foreach (['item_name' => 'Item name', 'category' => 'Category'] as $field => $label) {
        if ($values[$field] === '') {
            $errors[$field] = $label . ' is required.';
        }
    }
    foreach (['item_name' => 255, 'category' => 255, 'description' => 2000] as $field => $limit) {
        $characterCount = preg_match_all('/./us', $values[$field]);
        if ($characterCount === false) {
            $errors[$field] = 'Enter valid text for ' . str_replace('_', ' ', $field) . '.';
        } elseif ($characterCount > $limit) {
            $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' must be ' . $limit . ' characters or fewer.';
        }
    }
    if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $values['price']) || (float) $values['price'] < 0) {
        $errors['price'] = 'Enter a nonnegative price with up to two decimal places.';
    }

    if (!$errors) {
        try {
            $itemId = createMenuItem($pdo, $restaurantId, $values);
            header('Location: ' . ($isRestaurantAccount
                ? '/restaurant/index.php?menu_updated=added'
                : 'view.php?id=' . $itemId . '&restaurant_id=' . $restaurantId), true, 303);
            exit;
        } catch (Throwable $error) {
            error_log((string) $error);
            $formError = 'The menu item could not be saved. Please try again.';
        }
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
            <h1>Add Menu Item</h1>
            <p class="subtitle">Add a dish to <?= $h((string) $restaurant['name']) ?>’s menu.</p>
        </div>
    </div>
    <hr class="section-divider">
    <?php if ($formError !== ''): ?><p role="alert" class="secondary-text"><?= $h($formError) ?></p><?php endif; ?>
    <?php if ($errors): ?>
        <div role="alert" aria-label="Please correct the form errors"><ul>
            <?php foreach ($errors as $error): ?><li><?= $h($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
        <div class="form-grid">
            <div><label for="item_name">Item name *</label><input id="item_name" name="item_name"
                    value="<?= $h($values['item_name']) ?>" maxlength="255" required placeholder="e.g. Signature Truffle Burger"></div>
            <div><label for="category">Category *</label><input id="category" name="category"
                    value="<?= $h($values['category']) ?>" maxlength="255" required placeholder="Entrées"></div>
            <div><label for="price">Price *</label><input id="price" name="price" type="number" min="0" step="0.01"
                    value="<?= $h($values['price']) ?>" required placeholder="18.50"></div>
            <div class="full-width"><label for="description">Description</label><textarea id="description"
                    name="description" maxlength="2000" placeholder="Describe the dish and ingredients"><?= $h($values['description']) ?></textarea></div>
        </div>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Add Menu Item</button>
            <a class="button" href="<?= $h($menuReturnUrl) ?>">Cancel</a>
        </div>
    </form>
</main>
</body>
</html>
