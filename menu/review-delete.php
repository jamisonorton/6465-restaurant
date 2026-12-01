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
    <h1>Delete Review</h1>
    <p>Delete this review and its rating?</p>
    <p class="secondary-text">Prototype only: this action does not delete data.</p>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-actions"><button class="button button-primary">Confirm Delete</button><a class="button"
                href="view.php?id=1&restaurant_id=<?= $rid ?>">Cancel</a></div>
        <p id="msg" role="status"></p>
    </form>
</main>
<script>document.querySelector('form').addEventListener('submit', e => { e.preventDefault(); document.getElementById('msg').textContent = 'Prototype preview: no review was deleted.' })</script>
</body>

</html>