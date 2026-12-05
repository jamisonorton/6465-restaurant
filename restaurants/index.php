<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../repositories/restaurantPDO.php';

$user = requireLogin(openDatabase());
if ($user['role'] === 'restaurant') {
    header('Location: /restaurant/index.php', true, 303);
    exit;
}
try {
    $restaurants = listRestaurantsWithRatings(openDatabase(), $user['role'] === 'admin');
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('The restaurant directory could not be loaded. Please try again later.');
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>

<main class="page-container">
    <div class="page-heading">
        <div>
            <h1><?= $user['role'] === 'admin' ? 'Manage Restaurants' : 'Restaurants' ?></h1>
            <p class="subtitle">
                <?= $user['role'] === 'admin'
                    ? 'View restaurant profiles or add a new restaurant.'
                    : 'Browse restaurant profiles and menus.' ?>
            </p>
        </div>
        <?php if ($user['role'] === 'admin'): ?>
            <a class="button button-primary" href="add.php">+ Add Restaurant</a>
        <?php endif; ?>
    </div>

    <?php if (!$restaurants): ?>
        <p>No restaurants are available. Select Add Restaurant to create a profile.</p>
    <?php else: ?>
        <div class="table-container">
            <table>
                <caption class="table-caption">
                    Restaurant directory — fictional sample data loaded from SQLite
                </caption>
                <thead>
                    <tr>
                        <th scope="col">Restaurant name</th>
                        <th scope="col">Cuisine</th>
                        <th scope="col">Status</th>
                        <th scope="col">Menu items</th>
                        <th scope="col">Reviews</th>
                        <th scope="col">Average rating</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($restaurants as $restaurant): ?>
                        <tr>
                            <th scope="row"><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></th>
                            <td><?= htmlspecialchars($restaurant['cuisine'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="status"><?= htmlspecialchars($restaurant['status'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td><?= (int) $restaurant['menu_item_count'] ?></td>
                            <td><?= (int) $restaurant['review_count'] ?></td>
                            <td>
                                <?php if ($restaurant['average_rating'] === null): ?>
                                    No reviews yet
                                <?php else: ?>
                                    <?= number_format((float) $restaurant['average_rating'], 1) ?> / 5
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button"
                                       href="view.php?id=<?= (int) $restaurant['restaurant_id'] ?>"
                                       aria-label="View <?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?>">View</a>
                                    <?php if ($user['role'] === 'admin'): ?>
                                        <a class="button"
                                           href="edit.php?id=<?= (int) $restaurant['restaurant_id'] ?>"
                                           aria-label="Edit <?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?>">Edit</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p class="restaurant-count">
        <?= count($restaurants) ?> <?= count($restaurants) === 1 ? 'restaurant' : 'restaurants' ?>
    </p>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
