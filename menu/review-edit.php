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

$ratingValue = (string) $review['rating'];
$reviewText = (string) $review['review_text'];
$errors = [];
$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $ratingValue = isset($_POST['rating']) && is_string($_POST['rating']) ? trim($_POST['rating']) : '';
    $reviewText = isset($_POST['review_text']) && is_string($_POST['review_text'])
        ? trim($_POST['review_text'])
        : '';

    if (!ctype_digit($ratingValue) || (int) $ratingValue < 1 || (int) $ratingValue > 5) {
        $errors['rating'] = 'Choose a rating from 1 to 5.';
    }
    if ($reviewText === '') {
        $errors['review_text'] = 'Review text is required.';
    } else {
        $characterCount = preg_match_all('/./us', $reviewText);
        if ($characterCount === false) {
            $errors['review_text'] = 'Enter valid text for your review.';
        } elseif ($characterCount > 150) {
            $errors['review_text'] = 'Review text must be 150 characters or fewer.';
        }
    }

    if (!$errors) {
        try {
            updateReview($pdo, $reviewId, (int) $ratingValue, $reviewText);
            header('Location: /customer/customer_profile.php?review_updated=1', true, 303);
            exit;
        } catch (Throwable $error) {
            error_log((string) $error);
            $formError = 'Your review could not be updated. Please try again.';
        }
    }
}

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main class="page-container">
    <a class="back-link" href="/customer/customer_profile.php">&larr; Back to Profile</a>
    <h1>Edit Item Review</h1>
    <p class="subtitle"><?= $h((string) $item['item_name']) ?> · <?= $h((string) $item['restaurant_name']) ?></p>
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
            <div>
                <label for="rating">Rating *</label>
                <select id="rating" name="rating" required>
                    <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                        <option value="<?= $rating ?>" <?= $ratingValue === (string) $rating ? 'selected' : '' ?>><?= $rating ?> / 5</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="full-width">
                <label for="review_text">Review *</label>
                <textarea id="review_text" name="review_text" maxlength="150" required><?= $h($reviewText) ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Save Changes</button>
            <a class="button" href="/customer/customer_profile.php">Cancel</a>
        </div>
    </form>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
