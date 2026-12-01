<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../repositories/userPDO.php';
$user = requireLogin(openDatabase());
$pdo = openDatabase();
$sampleReviews = [
    ['id' => 1, 'rating' => 5, 'text' => 'Rich and perfectly cooked.'],
    ['id' => 2, 'rating' => 4, 'text' => 'Great burger, a little salty.'],
];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
$rid = (int) ($_GET['restaurant_id'] ?? 1); ?>
<main class="page-container"><a class="back-link" href="index.php?restaurant_id=<?= $rid ?>">&larr; Back to Menu</a>
    <div class="page-heading">
        <div>
            <h1>Signature Truffle Burger</h1>
            <p class="subtitle">Entrées · $18.50</p>
            <p>House-ground beef, truffle aioli, aged cheddar.</p>
        </div>
        <?php if ($user['role'] === 'admin'): ?>
            <a class="button button-primary" href="edit.php?id=1&restaurant_id=<?= $rid ?>">Edit Item</a>
        <?php endif; ?>
    </div>
    <hr class="section-divider">
    <div class="page-heading">
        <div>
            <h2>Guest Reviews</h2>
            <p class="subtitle">Average 4.5 / 5 · 2 reviews</p>
        </div>
        <?php if ($user['role'] === 'user'): ?>
            <a class="button" href="review-add.php?item_id=1&restaurant_id=<?= $rid ?>">+ Add Review</a>
        <?php endif; ?>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Rating</th>
                    <th>Review</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sampleReviews as $review):
                    $storedReview = findReviewById($pdo, $review['id']);
                    $canManage = $storedReview !== null
                        && ($user['role'] === 'admin' || (int) $storedReview['user_id'] === (int) $user['user_id']); ?>
                    <tr>
                        <td><?= $review['rating'] ?> / 5</td>
                        <td><?= htmlspecialchars($review['text'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ($canManage): ?>
                                <div class="actions">
                                    <a class="button" href="review-edit.php?id=<?= $review['id'] ?>&restaurant_id=<?= $rid ?>">Edit</a>
                                    <a class="button" href="review-delete.php?id=<?= $review['id'] ?>&restaurant_id=<?= $rid ?>">Delete</a>
                                </div>
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main><?php require_once '../includes/footer.php'; ?>