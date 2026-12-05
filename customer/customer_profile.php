<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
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
$statement = $pdo->prepare(
    'SELECT v.reaction, v.updated_at,
            m.item_id, m.item_name, m.restaurant_id, m.status AS item_status,
            rest.name AS restaurant_name, rest.status AS restaurant_status
     FROM menu_item_votes AS v
     JOIN menu_items AS m ON m.item_id = v.item_id
     JOIN restaurants AS rest ON rest.restaurant_id = m.restaurant_id
     WHERE v.user_id = :user_id
     ORDER BY v.updated_at DESC, m.item_name COLLATE NOCASE'
);
$statement->execute(['user_id' => $user['user_id']]);
$votes = $statement->fetchAll();
$successMessage = '';
if (($_GET['review_added'] ?? '') === '1') {
    $successMessage = 'Review submitted successfully.';
} elseif (($_GET['review_updated'] ?? '') === '1') {
    $successMessage = 'Review updated successfully.';
} elseif (($_GET['review_deleted'] ?? '') === '1') {
    $successMessage = 'Review deleted successfully.';
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>

<main class="page-container">
    <div class="page-heading">
        <div>
            <h1>My Profile</h1>
            <p class="subtitle">Your account information, submitted reviews, and dish votes.</p>
        </div>
    </div>

    <?php if ($successMessage !== ''): ?>
        <p role="status" class="secondary-text"><?= htmlspecialchars($successMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php endif; ?>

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

    <h2 class="mt-8 text-2xl font-bold">My Dish Likes and Dislikes</h2>
    <?php if (!$votes): ?>
        <p>You have not liked or disliked any menu items yet.</p>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Menu item</th>
                        <th scope="col">Restaurant</th>
                        <th scope="col">Your vote</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($votes as $vote): ?>
                        <tr>
                            <th scope="row">
                                <?php if ($vote['item_status'] === 'Available' && $vote['restaurant_status'] === 'Active'): ?>
                                    <a href="/menu/view.php?id=<?= (int) $vote['item_id'] ?>&amp;restaurant_id=<?= (int) $vote['restaurant_id'] ?>">
                                        <?= htmlspecialchars($vote['item_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php else: ?>
                                    <?= htmlspecialchars($vote['item_name'], ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </th>
                            <td><?= htmlspecialchars($vote['restaurant_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $vote['reaction'] === 'like' ? 'Liked' : 'Disliked' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
