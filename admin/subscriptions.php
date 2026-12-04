<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/subscriptionPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['admin']);

try {
    $restaurants = listSubscriptionRestaurants($pdo);
    $subscriptions = listRestaurantSubscriptions($pdo);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('Subscription information could not be loaded. Please try again later.');
}

$selectedRestaurantId = null;
if (array_key_exists('restaurant_id', $_GET)) {
    $selectedRestaurantId = filter_input(INPUT_GET, 'restaurant_id', FILTER_VALIDATE_INT);
    if (!$selectedRestaurantId || $selectedRestaurantId < 1) {
        http_response_code(400);
        exit('A valid restaurant ID is required.');
    }
    $restaurantExists = false;
    foreach ($restaurants as $restaurant) {
        if ((int) $restaurant['restaurant_id'] === $selectedRestaurantId) {
            $restaurantExists = true;
            break;
        }
    }
    if (!$restaurantExists) {
        http_response_code(404);
        exit('Restaurant not found.');
    }
}

$values = [
    'restaurant_id' => $selectedRestaurantId ? (string) $selectedRestaurantId : '',
    'status' => 'Active',
    'monthly_amount' => '',
];
if ($selectedRestaurantId) {
    $existingSubscription = findRestaurantSubscription($pdo, $selectedRestaurantId);
    if ($existingSubscription) {
        $values['status'] = (string) $existingSubscription['status'];
        $values['monthly_amount'] = number_format((float) $existingSubscription['monthly_amount'], 2, '.', '');
    }
}

$errors = [];
$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);
    $restaurantIdValue = isset($_POST['restaurant_id']) && is_string($_POST['restaurant_id'])
        ? trim($_POST['restaurant_id'])
        : '';
    $statusValue = isset($_POST['status']) && is_string($_POST['status'])
        ? trim($_POST['status'])
        : '';
    $amountValue = isset($_POST['monthly_amount']) && is_string($_POST['monthly_amount'])
        ? trim($_POST['monthly_amount'])
        : '';
    $values = [
        'restaurant_id' => $restaurantIdValue,
        'status' => $statusValue,
        'monthly_amount' => $amountValue,
    ];

    $restaurantId = ctype_digit($restaurantIdValue) ? (int) $restaurantIdValue : 0;
    $restaurantExists = false;
    foreach ($restaurants as $restaurant) {
        if ((int) $restaurant['restaurant_id'] === $restaurantId) {
            $restaurantExists = true;
            break;
        }
    }
    if (!$restaurantExists) {
        $errors['restaurant_id'] = 'Choose a restaurant.';
    }
    if (!in_array($statusValue, ['Active', 'Cancelled'], true)) {
        $errors['status'] = 'Choose a valid subscription status.';
    }
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $amountValue)) {
        $errors['monthly_amount'] = 'Enter a nonnegative monthly fee with up to two decimal places.';
    }

    if (!$errors) {
        try {
            saveRestaurantSubscription($pdo, $restaurantId, $statusValue, $amountValue);
            header('Location: /admin/subscriptions.php?saved=1', true, 303);
            exit;
        } catch (Throwable $error) {
            error_log((string) $error);
            $formError = 'The subscription could not be saved. Please try again.';
        }
    }
}

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$saved = ($_GET['saved'] ?? '') === '1';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main class="page-container">
    <a class="back-link" href="index.php">&larr; Back to Admin Dashboard</a>
    <div class="page-heading">
        <div>
            <h1>Manage Subscriptions</h1>
            <p class="subtitle">Record a restaurant’s subscription status and monthly fee.</p>
        </div>
    </div>

    <?php if ($saved): ?><p role="status" class="secondary-text">Subscription saved successfully.</p><?php endif; ?>
    <?php if ($formError !== ''): ?><p role="alert" class="secondary-text"><?= $h($formError) ?></p><?php endif; ?>
    <?php if ($errors): ?>
        <div role="alert" aria-label="Please correct the form errors"><ul>
            <?php foreach ($errors as $error): ?><li><?= $h($error) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <section class="mb-10">
        <h2 class="text-xl font-semibold">Record or update a subscription</h2>
        <p class="secondary-text">This records the monthly fee in the platform. It does not process a payment.</p>
        <form method="post" class="mt-4">
            <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
            <div class="form-grid">
                <div>
                    <label for="restaurant_id">Restaurant *</label>
                    <select id="restaurant_id" name="restaurant_id" required>
                        <option value="">Choose a restaurant</option>
                        <?php foreach ($restaurants as $restaurant): ?>
                            <option value="<?= (int) $restaurant['restaurant_id'] ?>"
                                <?= $values['restaurant_id'] === (string) $restaurant['restaurant_id'] ? 'selected' : '' ?>>
                                <?= $h((string) $restaurant['name']) ?><?= $restaurant['status'] === 'Archived' ? ' (Archived)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="status">Subscription status *</label>
                    <select id="status" name="status" required>
                        <option value="Active" <?= $values['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Cancelled" <?= $values['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label for="monthly_amount">Monthly fee (USD) *</label>
                    <input id="monthly_amount" name="monthly_amount" type="number" min="0" max="99999999.99"
                        step="0.01" value="<?= $h($values['monthly_amount']) ?>" required placeholder="49.00">
                </div>
            </div>
            <div class="form-actions mt-4">
                <button class="button button-primary" type="submit">Save Subscription</button>
                <a class="button" href="index.php">Cancel</a>
            </div>
        </form>
    </section>

    <h2 class="text-xl font-semibold">Recorded subscriptions</h2>
    <?php if (!$subscriptions): ?>
        <p>No subscription records yet.</p>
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
                            <td><?= $h((string) $subscription['status']) ?></td>
                            <td>$<?= number_format((float) $subscription['monthly_amount'], 2) ?> / month</td>
                            <td><?= $h((string) $subscription['updated_at']) ?></td>
                            <td><a class="button" href="subscriptions.php?restaurant_id=<?= (int) $subscription['restaurant_id'] ?>">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
