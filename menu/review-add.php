<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/menuPDO.php';
require_once __DIR__ . '/../repositories/reviewPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['user']);
$itemId = filter_input(INPUT_GET, 'item_id', FILTER_VALIDATE_INT);
if (!$itemId || $itemId < 1) {
    http_response_code(400);
    exit('A valid menu item ID is required.');
}

try {
    $item = findMenuItemById($pdo, $itemId);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('The menu item could not be loaded. Please try again later.');
}
if (!$item || $item['status'] !== 'Available' || $item['restaurant_status'] !== 'Active') {
    http_response_code(404);
    exit('Menu item not found.');
}
$restaurantId = (int) $item['restaurant_id'];

$ratingValue = '';
$reviewText = '';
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
            createReview($pdo, $itemId, (int) $user['user_id'], (int) $ratingValue, $reviewText);
            header('Location: /customer/customer_profile.php?review_added=1', true, 303);
            exit;
        } catch (Throwable $error) {
            error_log((string) $error);
            $formError = 'Your review could not be saved. Please try again.';
        }
    }
}

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main class="page-container">
    <a class="back-link" href="view.php?id=<?= $itemId ?>&amp;restaurant_id=<?= $restaurantId ?>">&larr; Back to Item</a>
    <h1>Add Item Review</h1>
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
                    <option value="">Choose rating</option>
                    <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                        <option value="<?= $rating ?>" <?= $ratingValue === (string) $rating ? 'selected' : '' ?>><?= $rating ?> / 5</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="full-width">
                <label for="review_text">Review *</label>
                <textarea id="review_text" name="review_text" maxlength="150" required
                    placeholder="Share your experience with this dish"><?= $h($reviewText) ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Add Review</button>
            <a class="button" href="view.php?id=<?= $itemId ?>&amp;restaurant_id=<?= $restaurantId ?>">Cancel</a>
        </div>
    </form>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
