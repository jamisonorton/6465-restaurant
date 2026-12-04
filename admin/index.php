<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/subscriptionPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['admin']);

try {
    $subscriptions = listRestaurantSubscriptions($pdo);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('The admin dashboard could not be loaded. Please try again later.');
}

$activeSubscriptions = array_filter(
    $subscriptions,
    static fn(array $subscription): bool => $subscription['status'] === 'Active'
);
$activeMonthlyTotal = array_sum(array_map(
    static fn(array $subscription): float => (float) $subscription['monthly_amount'],
    $activeSubscriptions
));
$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main class="page-container">
    <div class="page-heading">
        <div>
            <h1>Admin Dashboard</h1>
            <p class="subtitle">Review restaurant subscriptions and their recorded monthly fees.</p>
        </div>
        <a class="button button-primary" href="subscriptions.php">Manage subscriptions</a>
    </div>

    <section class="details-grid" aria-label="Subscription summary">
        <div>
            <dt>Active subscriptions</dt>
            <dd><?= count($activeSubscriptions) ?></dd>
        </div>
        <div>
            <dt>Active monthly fees</dt>
            <dd>$<?= number_format($activeMonthlyTotal, 2) ?> / month</dd>
        </div>
    </section>

    <h2 class="mt-8 text-2xl font-bold">Restaurant subscriptions</h2>
    <?php if (!$subscriptions): ?>
        <p>No subscription records yet. Select Manage subscriptions to record one.</p>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Restaurant</th>
                        <th scope="col">Status</th>
                        <th scope="col">Monthly fee</th>
                        <th scope="col">Last updated</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscriptions as $subscription): ?>
                        <tr>
                            <th scope="row"><?= $h((string) $subscription['restaurant_name']) ?></th>
                            <td><span class="status"><?= $h((string) $subscription['status']) ?></span></td>
                            <td>$<?= number_format((float) $subscription['monthly_amount'], 2) ?> / month</td>
                            <td><?= $h((string) $subscription['updated_at']) ?></td>
                            <td>
                                <a class="button" href="subscriptions.php?restaurant_id=<?= (int) $subscription['restaurant_id'] ?>">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
