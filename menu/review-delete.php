<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/userPDO.php';
require_once __DIR__ . '/../repositories/menuPDO.php';
require_once __DIR__ . '/../repositories/reviewPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
$reviewId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$reviewId || $reviewId < 1) {
    http_response_code(400);
    exit('A valid review ID is required.');
}

try {
    $review = findReviewById($pdo, $reviewId);
    if (!$review) {
        http_response_code(404);
        exit('Review not found.');
    }
    requireRole($user, ['user', 'admin']);
    requireOwnerOrAdmin($user, (int) $review['user_id']);
    $item = findMenuItemById($pdo, (int) $review['item_id']);
    if (!$item) {
        http_response_code(404);
        exit('The reviewed menu item could not be found.');
    }
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('The review could not be loaded. Please try again later.');
}

$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    if (($_POST['action'] ?? '') !== 'confirm_delete') {
        http_response_code(400);
        exit('Invalid review action.');
    }
    try {
        deleteReview($pdo, $reviewId);
        header('Location: /customer/customer_profile.php?review_deleted=1', true, 303);
        exit;
    } catch (Throwable $error) {
        error_log((string) $error);
        $formError = 'Your review could not be deleted. Please try again.';
    }
}

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main class="page-container">
    <a class="back-link" href="/customer/customer_profile.php">&larr; Back to Profile</a>
    <h1>Delete Review</h1>
    <p>Delete this review of <?= $h((string) $item['item_name']) ?> at <?= $h((string) $item['restaurant_name']) ?>?</p>
    <p class="secondary-text">This removes the review and rating from the item and your profile.</p>
    <?php if ($formError !== ''): ?><p role="alert" class="secondary-text"><?= $h($formError) ?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
        <div class="form-actions">
            <button class="button button-primary" type="submit" name="action" value="confirm_delete">Confirm Delete</button>
            <a class="button" href="/customer/customer_profile.php">Cancel</a>
        </div>
    </form>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
