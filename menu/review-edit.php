<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/userPDO.php';
$pdo = openDatabase();
$user = requireLogin($pdo);
$reviewId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$review = $reviewId ? findReviewById($pdo, $reviewId) : null;
if (!$review) {
    http_response_code(404);
    exit('Review not found.');
}
requireRole($user, ['user', 'admin']);
requireOwnerOrAdmin($user, (int) $review['user_id']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
}
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
$rid = (int) ($_GET['restaurant_id'] ?? 1); ?>
<main class="page-container"><a class="back-link" href="view.php?id=1&restaurant_id=<?= $rid ?>">&larr; Back to Item</a>
    <h1>Edit Item Review</h1>
    <p class="subtitle">Update review text or rating.</p>
    <hr class="section-divider">
    <p class="secondary-text">Prototype only: this form does not save changes.</p>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-grid">
            <div><label for="rating">Rating *</label><select id="rating" name="rating" required>
                    <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                        <option value="<?= $rating ?>" <?= (int) $review['rating'] === $rating ? 'selected' : '' ?>><?= $rating ?></option>
                    <?php endfor; ?>
                </select></div>
            <div class="full-width"><label for="review">Review *</label><textarea id="review" name="review_text"
                    maxlength="150" required><?= htmlspecialchars($review['review_text'], ENT_QUOTES, 'UTF-8') ?></textarea></div>
        </div>
        <div class="form-actions"><button class="button button-primary">Save Changes</button><a class="button"
                href="view.php?id=1&restaurant_id=<?= $rid ?>">Cancel</a></div>
        <p id="msg" role="status"></p>
    </form>
</main>
<script>document.querySelector('form').addEventListener('submit', e => { e.preventDefault(); document.getElementById('msg').textContent = 'Prototype preview: your changes were not saved.' })</script>
</body>

</html>