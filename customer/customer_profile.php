<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
require_once __DIR__ . '/../repositories/followPDO.php';

$followedRestaurants = listFollowedRestaurants(
    $pdo,
    (int) $user['user_id']
);
$statement = $pdo->prepare(
    'SELECT r.review_id, r.rating, r.review_text, r.created_at,
            m.item_id, m.item_name, m.restaurant_id, rest.name AS restaurant_name
     FROM reviews AS r
     JOIN menu_items AS m ON m.item_id = r.item_id
     JOIN restaurants AS rest ON rest.restaurant_id = m.restaurant_id
     WHERE r.user_id = :user_id
     ORDER BY r.created_at DESC, r.review_id DESC'
);
$statement->execute(['user_id' => $user['user_id']]);
$reviews = $statement->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>

<main class="page-container">
    <div class="page-heading">
        <div>
            <h1>My Profile</h1>
            <p class="subtitle">Your account information and submitted reviews.</p>
        </div>
    </div>

    <section class="details-grid" aria-label="Account information">
        <div>
            <dt>Username</dt>
            <dd><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
        <div>
            <dt>Email</dt>
            <dd><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
    </section>

    <h2 class="mt-8 text-2xl font-bold">My Reviews</h2>
    <?php if (!$reviews): ?>
        <p>You have not submitted any reviews yet.</p>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Menu item</th>
                        <th scope="col">Restaurant</th>
                        <th scope="col">Rating</th>
                        <th scope="col">Review</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $review): ?>
                        <tr>
                            <th scope="row">
                                <a href="/menu/view.php?id=<?= (int) $review['item_id'] ?>&restaurant_id=<?= (int) $review['restaurant_id'] ?>">
                                    <?= htmlspecialchars($review['item_name'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </th>
                            <td><?= htmlspecialchars($review['restaurant_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $review['rating'] ?> / 5</td>
                            <td><?= htmlspecialchars($review['review_text'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div class="actions">
                                    <a class="button" href="/menu/review-edit.php?id=<?= (int) $review['review_id'] ?>">Edit</a>
                                    <a class="button" href="/menu/review-delete.php?id=<?= (int) $review['review_id'] ?>">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <hr class="section-divider">

<h2 class="mt-8 text-2xl font-bold">
    My Followed Restaurants
</h2>

<?php if (!$followedRestaurants): ?>
    <p>You are not following any restaurants yet.</p>
<?php else: ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Restaurant</th>
                    <th>Cuisine</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($followedRestaurants as $restaurant): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($restaurant['cuisine'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td>
                            <a class="button"
                               href="../restaurants/view.php?id=<?= (int) $restaurant['restaurant_id'] ?>">
                                View Restaurant
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
