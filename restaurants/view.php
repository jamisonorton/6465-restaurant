<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/restaurantPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
$restaurantId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$restaurantId || $restaurantId < 1) {
    http_response_code(400);
    exit('A valid restaurant ID is required.');
}
if ($user['role'] === 'restaurant'
    && (int) ($user['restaurant_id'] ?? 0) !== $restaurantId) {
    http_response_code(404);
    exit('Restaurant not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole($user, ['admin']);
    verifyCsrfToken($_POST);

    $action = $_POST['action'] ?? '';
    $status = null;
    if ($action === 'archive') {
        $status = 'Archived';
    } elseif ($action === 'restore') {
        $status = 'Active';
    }
    if ($status === null) {
        http_response_code(400);
        exit('Invalid restaurant action.');
    }

    try {
        updateRestaurantStatus($pdo, $restaurantId, $status);
        header('Location: view.php?id=' . $restaurantId . '&updated=' . strtolower($status), true, 303);
        exit;
    } catch (Throwable $error) {
        error_log((string) $error);
        http_response_code(500);
        exit('The restaurant status could not be updated. Please try again later.');
    }
}

try {
    $restaurant = findRestaurantById($pdo, $restaurantId);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('The restaurant could not be loaded. Please try again later.');
}
if (!$restaurant) {
    http_response_code(404);
    exit('Restaurant not found.');
}

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$isArchived = $restaurant['status'] === 'Archived';
$updated = $_GET['updated'] ?? '';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>

<main class="page-container">
    <a class="back-link" href="index.php">&larr; Back to Restaurants</a>

    <?php if (in_array($updated, ['active', 'archived'], true)): ?>
        <p role="status" class="secondary-text">
            Restaurant <?= $updated === 'archived' ? 'archived' : 'restored' ?> successfully.
        </p>
    <?php endif; ?>

    <div class="page-heading">
        <div>
            <h1><?= $h((string) $restaurant['name']) ?></h1>
            <p><span class="status"><?= $h((string) $restaurant['status']) ?></span></p>
            <p class="subtitle">Restaurant profile</p>
        </div>

        <?php if ($user['role'] === 'admin'): ?>
            <a class="button button-primary" href="edit.php?id=<?= $restaurantId ?>">Edit Restaurant</a>
        <?php endif; ?>
    </div>

    <hr class="section-divider">

    <dl class="details-grid">
        <div>
            <dt>Cuisine</dt>
            <dd><?= $h((string) $restaurant['cuisine']) ?></dd>
        </div>

        <div>
            <dt>Phone</dt>
            <dd><?= $restaurant['phone'] !== null && $restaurant['phone'] !== ''
                ? $h((string) $restaurant['phone'])
                : 'Not provided' ?></dd>
        </div>

        <div class="full-width">
            <dt>Address</dt>
            <dd><?= $h((string) $restaurant['address']) ?></dd>
        </div>

        <div class="full-width">
            <dt>Description</dt>
            <dd><?= $restaurant['description'] !== null && $restaurant['description'] !== ''
                ? nl2br($h((string) $restaurant['description']))
                : 'No description provided.' ?></dd>
        </div>
    </dl>

    <hr class="section-divider">

    <section class="archive-section" aria-labelledby="menu-heading">
        <div>
            <h2 id="menu-heading">Menu items and reviews</h2>
            <p class="secondary-text">Manage dishes, review item feedback, and see the restaurant’s aggregate rating.</p>
        </div>
        <a class="button button-primary" href="../menu/index.php?restaurant_id=<?= $restaurantId ?>">
            <?= $user['role'] === 'admin' ? 'Manage Menu' : 'View Menu' ?>
        </a>
    </section>

    <?php if ($user['role'] === 'admin'): ?>
        <hr class="section-divider">
        <section class="archive-section" aria-labelledby="archive-heading">
            <div>
                <h2 id="archive-heading"><?= $isArchived ? 'Restore restaurant' : 'Archive restaurant' ?></h2>
                <p class="secondary-text">
                    <?= $isArchived
                        ? 'Make this restaurant active in the platform again.'
                        : 'Hide this restaurant from public listings while preserving its menu items and reviews.' ?>
                </p>
            </div>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
                <button class="button" type="submit" name="action" value="<?= $isArchived ? 'restore' : 'archive' ?>">
                    <?= $isArchived ? 'Restore Restaurant' : 'Archive Restaurant' ?>
                </button>
            </form>
        </section>
    <?php endif; ?>

    <footer class="site-footer">Craving Index</footer>
</main>
</body>
</html>
