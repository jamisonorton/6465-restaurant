<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
$user = requireLogin(openDatabase());
require_once __DIR__ . '/../repositories/followPDO.php';

$pdo = openDatabase();

$restaurantId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$restaurantId || $restaurantId < 1) {
    http_response_code(400);
    exit('Invalid restaurant ID.');
}

$statement = $pdo->prepare(
    'SELECT * FROM restaurants
     WHERE restaurant_id = :id'
);

$statement->execute(['id' => $restaurantId]);
$restaurant = $statement->fetch();

if (!$restaurant) {
    http_response_code(404);
    exit('Restaurant not found.');
}

$isFollowing = isFollowingRestaurant(
    $pdo,
    (int) $user['user_id'],
    $restaurantId
);
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

?>

<main class="page-container">
    <a class="back-link" href="index.php">
        &larr; Back to Restaurants
    </a>

    <div class="page-heading">
        <div>
             <h1><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p><span class="status"><?= htmlspecialchars($restaurant['status'], ENT_QUOTES, 'UTF-8') ?></span></p>
            <p class="subtitle">Restaurant profile</p>
            <?php if ($user['role'] === 'user'): ?>
    <form method="POST" action="follow.php">
        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

        <input type="hidden" name="restaurant_id"
            value="<?= (int) $restaurantId ?>">

        <input type="hidden" name="action"
            value="<?= $isFollowing ? 'unfollow' : 'follow' ?>">

        <button type="submit" class="button button-primary">
            <?= $isFollowing ? 'Unfollow Restaurant' : 'Follow Restaurant' ?>
        </button>
    </form>
<?php endif; ?>
        </div>

        <?php if ($user['role'] === 'admin'): ?>
            <a class="button button-primary" href="edit.php?id=<?= (int) $restaurantId ?>">Edit Restaurant</a>
        <?php endif; ?>
    </div>

    <hr class="section-divider">

    <dl class="details-grid">
        <div>
            <dt>Cuisine</dt>
            <dd><?= htmlspecialchars($restaurant['cuisine'], ENT_QUOTES, 'UTF-8') ?></dd>
        </div>

        <div>
            <dt>Phone</dt>
            <dd><?= htmlspecialchars($restaurant['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></dd>
        </div>

        <div class="full-width">
            <dt>Address</dt>
           <dd><?= htmlspecialchars($restaurant['address'], ENT_QUOTES, 'UTF-8') ?></dd>
        </div>

        <div class="full-width">
            <dt>Description</dt>
            <dd><?= htmlspecialchars($restaurant['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></dd>
        </div>
    </dl>

    <hr class="section-divider">

    <section class="archive-section" aria-labelledby="menu-heading">
        <div>
            <h2 id="menu-heading">Menu items and reviews</h2>
            <p class="secondary-text">Manage dishes, review item feedback, and see the restaurant’s aggregate rating.
            </p>
        </div>
        <a class="button button-primary" href="../menu/index.php?restaurant_id=<?= (int) $restaurantId ?>">
            <?= $user['role'] === 'admin' ? 'Manage Menu' : 'View Menu' ?>
        </a>
    </section>

    <?php if ($user['role'] === 'admin'): ?>
        <hr class="section-divider">
        <section class="archive-section" aria-labelledby="archive-heading">
            <div>
                <h2 id="archive-heading">Archive restaurant</h2>
                <p class="secondary-text">
                    Hide this restaurant from public listings while preserving its menu items and reviews.
                </p>
                <p class="secondary-text">Prototype only: this button does not save changes.</p>
            </div>
            <button class="button" type="button">Archive Restaurant</button>
        </section>
    <?php endif; ?>

    <footer class="site-footer">
        Craving Index — fictional sample data
    </footer>
</main>
</body>

</html>