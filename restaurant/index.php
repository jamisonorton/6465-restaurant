<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/restaurantPDO.php';
require_once __DIR__ . '/../repositories/menuPDO.php';
require_once __DIR__ . '/../repositories/subscriptionPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['restaurant']);
$restaurantId = (int) ($user['restaurant_id'] ?? 0);
if ($restaurantId < 1) {
    http_response_code(403);
    exit('This account is not connected to a restaurant.');
}

try {
    $restaurant = findRestaurantById($pdo, $restaurantId);
    $subscription = findRestaurantSubscription($pdo, $restaurantId);
    $featuredItem = findFeaturedMenuItem($pdo, $restaurantId);
    $items = listMenuItemsForRestaurant($pdo, $restaurantId, true);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('The restaurant dashboard could not be loaded. Please try again later.');
}
if (!$restaurant) {
    http_response_code(404);
    exit('Restaurant not found.');
}

$subscriptionActive = $subscription !== null && $subscription['status'] === 'Active';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'feature') {
        $itemIdValue = isset($_POST['item_id']) && is_string($_POST['item_id']) ? $_POST['item_id'] : '';
        $itemId = ctype_digit($itemIdValue) ? (int) $itemIdValue : 0;
        if (!$subscriptionActive) {
            $errors[] = 'An active Premium subscription is required to feature a menu item.';
        } elseif ($itemId < 1) {
            $errors[] = 'Choose a valid menu item.';
        } else {
            try {
                $item = findMenuItemById($pdo, $itemId);
                if (!$item || (int) $item['restaurant_id'] !== $restaurantId || $item['status'] !== 'Available') {
                    $errors[] = 'Choose an available menu item from your restaurant.';
                } else {
                    setFeaturedMenuItem($pdo, $restaurantId, $itemId);
                    header('Location: /restaurant/index.php?featured=1', true, 303);
                    exit;
                }
            } catch (Throwable $error) {
                error_log((string) $error);
                $errors[] = 'The featured item could not be updated. Please try again.';
            }
        }
    } elseif ($action === 'unfeature') {
        try {
            clearFeaturedMenuItem($pdo, $restaurantId);
            header('Location: /restaurant/index.php?unfeatured=1', true, 303);
            exit;
        } catch (Throwable $error) {
            error_log((string) $error);
            $errors[] = 'The featured item could not be removed. Please try again.';
        }
    } else {
        http_response_code(400);
        exit('Invalid restaurant dashboard action.');
    }

    // Reload the featured selection after a validation or database error.
    $featuredItem = findFeaturedMenuItem($pdo, $restaurantId);
}

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$notice = '';
if (($_GET['featured'] ?? '') === '1') {
    $notice = 'Featured menu item saved.';
} elseif (($_GET['unfeatured'] ?? '') === '1') {
    $notice = 'Featured menu item removed.';
} elseif (in_array($_GET['menu_updated'] ?? '', ['added', 'edited', 'archive', 'restore'], true)) {
    $notice = 'Menu updated successfully.';
}
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main class="page-container">
    <div class="page-heading">
        <div>
            <h1><?= $h((string) $restaurant['name']) ?> Dashboard</h1>
            <p class="subtitle">Manage your menu and choose one item to feature.</p>
        </div>
        <a class="button button-primary" href="/menu/add.php?restaurant_id=<?= $restaurantId ?>">+ Add Menu Item</a>
    </div>

    <?php if ($notice !== ''): ?><p role="status" class="secondary-text"><?= $h($notice) ?></p><?php endif; ?>
    <?php if ($errors): ?>
        <div role="alert" aria-label="There was a problem with your request"><ul>
            <?php foreach ($errors as $error): ?><li><?= $h($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <section class="details-grid" aria-label="Subscription status">
        <div>
            <dt>Subscription</dt>
            <dd><?= $subscriptionActive ? 'Premium active' : 'Inactive' ?></dd>
        </div>
        <div>
            <dt>Monthly fee on file</dt>
            <dd><?= $subscription ? '$' . number_format((float) $subscription['monthly_amount'], 2) . ' / month' : 'Not set' ?></dd>
        </div>
    </section>

    <?php if ($featuredItem): ?>
        <section class="my-8 rounded border p-4" aria-label="Current featured item">
            <div class="page-heading">
                <div>
                    <h2 class="text-xl font-semibold">Your featured item</h2>
                    <p><?= $h((string) $featuredItem['item_name']) ?> · <?= $h((string) $featuredItem['category']) ?></p>
                    <?php if (!$subscriptionActive || $featuredItem['status'] !== 'Available'): ?>
                        <p class="secondary-text">This item is not currently shown in the public Featured section.</p>
                    <?php endif; ?>
                </div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
                    <button class="button" type="submit" name="action" value="unfeature">Remove feature</button>
                </form>
            </div>
        </section>
    <?php elseif (!$subscriptionActive): ?>
        <p class="secondary-text">An active Premium subscription is required to feature a menu item. Contact the platform admin to activate your subscription.</p>
    <?php endif; ?>

    <h2 class="mt-8 text-2xl font-bold">Your menu</h2>
    <?php if (!$items): ?>
        <p>You have not added menu items yet.</p>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Item</th>
                        <th scope="col">Category</th>
                        <th scope="col">Price</th>
                        <th scope="col">Status</th>
                        <th scope="col">Featured</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <th scope="row"><?= $h((string) $item['item_name']) ?></th>
                            <td><?= $h((string) $item['category']) ?></td>
                            <td>$<?= number_format((float) $item['price'], 2) ?></td>
                            <td><?= $h((string) $item['status']) ?></td>
                            <td>
                                <?php if ($featuredItem && (int) $featuredItem['item_id'] === (int) $item['item_id']): ?>
                                    Featured
                                <?php elseif ($subscriptionActive && $item['status'] === 'Available'): ?>
                                    <form method="post">
                                        <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
                                        <input type="hidden" name="item_id" value="<?= (int) $item['item_id'] ?>">
                                        <button class="button" type="submit" name="action" value="feature">
                                            <?= $featuredItem ? 'Replace featured item' : 'Feature this item' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="/menu/edit.php?id=<?= (int) $item['item_id'] ?>">Edit</a>
                                    <a class="button" href="/menu/delete.php?id=<?= (int) $item['item_id'] ?>">
                                        <?= $item['status'] === 'Archived' ? 'Restore' : 'Archive' ?>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
