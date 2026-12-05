<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../repositories/restaurantPDO.php';
require_once __DIR__ . '/../repositories/menuPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
$isAdmin = $user['role'] === 'admin';
$isRestaurantAccount = $user['role'] === 'restaurant';
$isMenuManager = $isAdmin || $isRestaurantAccount;
$hasRestaurantId = $isRestaurantAccount || array_key_exists('restaurant_id', $_GET);
$restaurantId = null;
$restaurants = [];
$restaurant = null;
$items = [];

try {
    if ($hasRestaurantId) {
        if ($isRestaurantAccount) {
            $restaurantId = (int) $user['restaurant_id'];
            if (array_key_exists('restaurant_id', $_GET)
                && (int) filter_input(INPUT_GET, 'restaurant_id', FILTER_VALIDATE_INT) !== $restaurantId) {
                http_response_code(403);
                exit('You are not authorized to manage this restaurant menu.');
            }
        } else {
            $restaurantId = filter_input(INPUT_GET, 'restaurant_id', FILTER_VALIDATE_INT);
        }
        if (!$restaurantId || $restaurantId < 1) {
            http_response_code(400);
            exit('A valid restaurant ID is required.');
        }
        $restaurant = findRestaurantById($pdo, $restaurantId);
        if (!$restaurant || ($restaurant['status'] === 'Archived' && !$isAdmin)) {
            http_response_code(404);
            exit('Restaurant not found.');
        }
        $items = listMenuItemsForRestaurant($pdo, $restaurantId, $isMenuManager);
    } else {
        $restaurants = listRestaurantsWithRatings($pdo, $isAdmin);
    }
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('The menu information could not be loaded. Please try again later.');
}

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$updated = $_GET['updated'] ?? '';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main class="page-container">
    <?php if (!$hasRestaurantId): ?>
        <div class="page-heading">
            <div>
                <h1><?= $isAdmin ? 'Manage Menus' : 'Browse Menus' ?></h1>
                <p class="subtitle">Choose a restaurant to <?= $isAdmin ? 'edit' : 'view' ?> its menu.</p>
            </div>
        </div>

        <?php if (!$restaurants): ?>
            <p>No restaurants are available.</p>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <caption class="table-caption">Restaurants and their menus</caption>
                    <thead>
                        <tr>
                            <th scope="col">Restaurant</th>
                            <th scope="col">Cuisine</th>
                            <?php if ($isAdmin): ?><th scope="col">Status</th><?php endif; ?>
                            <th scope="col">Menu items</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($restaurants as $listedRestaurant): ?>
                            <tr>
                                <th scope="row"><?= $h((string) $listedRestaurant['name']) ?></th>
                                <td><?= $h((string) $listedRestaurant['cuisine']) ?></td>
                                <?php if ($isAdmin): ?>
                                    <td><?= $h((string) $listedRestaurant['status']) ?></td>
                                <?php endif; ?>
                                <td><?= (int) $listedRestaurant['menu_item_count'] ?></td>
                                <td>
                                    <a class="button button-primary"
                                       href="index.php?restaurant_id=<?= (int) $listedRestaurant['restaurant_id'] ?>">
                                        <?= $isAdmin ? 'Edit menu' : 'View menu' ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php if (in_array($updated, ['archive', 'restore'], true)): ?>
            <p role="status" class="secondary-text">
                Menu item <?= $updated === 'archive' ? 'archived' : 'restored' ?> successfully.
            </p>
        <?php endif; ?>
        <div class="page-heading">
            <div>
                <h1><?= $h((string) $restaurant['name']) ?> Menu</h1>
                <p class="subtitle">Browse dishes and read guest feedback.</p>
            </div>
            <?php if ($isMenuManager): ?>
                <a class="button button-primary" href="add.php?restaurant_id=<?= $restaurantId ?>">+ Add Menu Item</a>
            <?php endif; ?>
        </div>

        <section class="details-grid">
            <div><dt>Menu items</dt><dd><?= count($items) ?></dd></div>
            <div><dt>Restaurant status</dt><dd><?= $h((string) $restaurant['status']) ?></dd></div>
        </section>

        <?php if (!$items): ?>
            <p><?= $isAdmin ? 'No menu items yet. Add the first dish for this restaurant.' : 'No menu items are currently available.' ?></p>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Menu item</th>
                            <th scope="col">Category</th>
                            <th scope="col">Price</th>
                            <th scope="col">Average rating</th>
                            <?php if ($isMenuManager): ?><th scope="col">Status</th><?php endif; ?>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <th scope="row"><?= $h((string) $item['item_name']) ?></th>
                                <td><?= $h((string) $item['category']) ?></td>
                                <td>$<?= number_format((float) $item['price'], 2) ?></td>
                                <td>
                                    <?php if ($item['average_rating'] === null): ?>
                                        No reviews yet
                                    <?php else: ?>
                                        <?= number_format((float) $item['average_rating'], 1) ?> / 5
                                        (<?= (int) $item['review_count'] ?>)
                                    <?php endif; ?>
                                </td>
                                <?php if ($isMenuManager): ?>
                                    <td><?= $h((string) $item['status']) ?></td>
                                <?php endif; ?>
                                <td>
                                    <div class="actions">
                                        <a class="button" href="view.php?id=<?= (int) $item['item_id'] ?>&amp;restaurant_id=<?= $restaurantId ?>">View</a>
                                        <?php if ($isMenuManager): ?>
                                            <a class="button" href="edit.php?id=<?= (int) $item['item_id'] ?>&amp;restaurant_id=<?= $restaurantId ?>">Edit</a>
                                            <a class="button" href="delete.php?id=<?= (int) $item['item_id'] ?>&amp;restaurant_id=<?= $restaurantId ?>">
                                                <?= $item['status'] === 'Archived' ? 'Restore' : 'Archive' ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <p class="restaurant-count"><?= count($items) ?> <?= count($items) === 1 ? 'item' : 'items' ?></p>
        <a class="back-link" href="index.php">&larr; Back to Restaurants</a>
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
