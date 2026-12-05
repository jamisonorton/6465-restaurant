<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../repositories/menuPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$itemId || $itemId < 1) {
    http_response_code(400);
    exit('A valid menu item ID is required.');
}

try {
    $item = findMenuItemById($pdo, $itemId);
    if (!$item || ($user['role'] !== 'admin'
        && ($item['status'] !== 'Available' || $item['restaurant_status'] !== 'Active'))) {
        http_response_code(404);
        exit('Menu item not found.');
    }
    if ($user['role'] === 'restaurant'
        && (int) ($user['restaurant_id'] ?? 0) !== (int) $item['restaurant_id']) {
        http_response_code(404);
        exit('Menu item not found.');
    }
    $reviews = listReviewsForMenuItem($pdo, $itemId);
    $voteSummary = getMenuItemVoteSummary($pdo, $itemId, (int) $user['user_id']);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('The menu item could not be loaded. Please try again later.');
}

$restaurantId = (int) $item['restaurant_id'];
$canManageItem = $user['role'] === 'admin'
    || ($user['role'] === 'restaurant' && (int) ($user['restaurant_id'] ?? 0) === $restaurantId);
$averageRating = $reviews
    ? array_sum(array_map(static fn(array $review): int => (int) $review['rating'], $reviews)) / count($reviews)
    : null;
$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main class="page-container">
    <a class="back-link" href="index.php?restaurant_id=<?= $restaurantId ?>">&larr; Back to <?= $h((string) $item['restaurant_name']) ?> Menu</a>
    <div class="page-heading">
        <div>
            <h1><?= $h((string) $item['item_name']) ?></h1>
            <p class="subtitle"><?= $h((string) $item['category']) ?> · $<?= number_format((float) $item['price'], 2) ?></p>
            <p><?= $item['description'] !== null && $item['description'] !== ''
                ? nl2br($h((string) $item['description']))
                : 'No description provided.' ?></p>
            <?php if ($canManageItem): ?>
                <p class="status"><?= $h((string) $item['status']) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($canManageItem): ?>
            <div class="actions">
                <a class="button button-primary" href="edit.php?id=<?= $itemId ?>&amp;restaurant_id=<?= $restaurantId ?>">Edit Item</a>
                <a class="button" href="delete.php?id=<?= $itemId ?>&amp;restaurant_id=<?= $restaurantId ?>">
                    <?= $item['status'] === 'Archived' ? 'Restore Item' : 'Archive Item' ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
    <hr class="section-divider">

    <section class="my-6" aria-labelledby="dish-voting-heading">
        <h2 id="dish-voting-heading" class="text-xl font-semibold">Was this dish delicious?</h2>
        <p class="subtitle">Likes and dislikes are separate from star ratings and written reviews.</p>
        <div class="actions">
            <?php if ($user['role'] === 'user' && $item['status'] === 'Available'): ?>
                <form method="post" action="vote.php">
                    <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
                    <input type="hidden" name="item_id" value="<?= $itemId ?>">
                    <button class="button <?= $voteSummary['current_vote'] === 'like' ? 'button-primary' : '' ?>"
                            type="submit" name="reaction" value="like"
                            aria-pressed="<?= $voteSummary['current_vote'] === 'like' ? 'true' : 'false' ?>">
                        Like (<?= $voteSummary['likes'] ?>)
                    </button>
                </form>
                <form method="post" action="vote.php">
                    <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
                    <input type="hidden" name="item_id" value="<?= $itemId ?>">
                    <button class="button <?= $voteSummary['current_vote'] === 'dislike' ? 'button-primary' : '' ?>"
                            type="submit" name="reaction" value="dislike"
                            aria-pressed="<?= $voteSummary['current_vote'] === 'dislike' ? 'true' : 'false' ?>">
                        Dislike (<?= $voteSummary['dislikes'] ?>)
                    </button>
                </form>
            <?php else: ?>
                <span>Likes (<?= $voteSummary['likes'] ?>)</span>
                <span>Dislikes (<?= $voteSummary['dislikes'] ?>)</span>
                <?php if ($user['role'] !== 'user'): ?>
                    <span class="secondary-text">Customer accounts can vote on available dishes.</span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php if (($_GET['vote'] ?? '') === 'updated' && $user['role'] === 'user'): ?>
            <p role="status" class="secondary-text">Your dish vote was updated.</p>
        <?php endif; ?>
    </section>

    <div class="page-heading">
        <div>
            <h2>Guest Reviews</h2>
            <p class="subtitle">
                <?php if ($averageRating === null): ?>
                    No reviews yet
                <?php else: ?>
                    Average <?= number_format($averageRating, 1) ?> / 5 · <?= count($reviews) ?> <?= count($reviews) === 1 ? 'review' : 'reviews' ?>
                <?php endif; ?>
            </p>
        </div>
        <?php if ($user['role'] === 'user' && $item['status'] === 'Available'): ?>
            <a class="button" href="review-add.php?item_id=<?= $itemId ?>&amp;restaurant_id=<?= $restaurantId ?>">+ Add Review</a>
        <?php endif; ?>
    </div>

    <?php if (!$reviews): ?>
        <p>No reviews have been submitted for this menu item.</p>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr><th scope="col">Rating</th><th scope="col">Review</th><th scope="col">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $review): ?>
                        <tr>
                            <td><?= (int) $review['rating'] ?> / 5</td>
                            <td>
                                <strong><?= $h((string) $review['username']) ?></strong>
                                <p><?= $h((string) $review['review_text']) ?></p>
                            </td>
                            <td>
                                <?php if ($user['role'] === 'admin' || (int) $review['user_id'] === (int) $user['user_id']): ?>
                                    <div class="actions">
                                        <a class="button" href="review-edit.php?id=<?= (int) $review['review_id'] ?>&amp;restaurant_id=<?= $restaurantId ?>">Edit</a>
                                        <a class="button" href="review-delete.php?id=<?= (int) $review['review_id'] ?>&amp;restaurant_id=<?= $restaurantId ?>">Delete</a>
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
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
