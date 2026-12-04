<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../repositories/restaurantPDO.php';

$pdo = openDatabase();
$user = requireLogin($pdo);
requireRole($user, ['admin']);

$restaurantId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$restaurantId || $restaurantId < 1) {
    http_response_code(400);
    exit('A valid restaurant ID is required.');
}

try {
    $restaurant = findRestaurantById($pdo, $restaurantId);
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    exit('The restaurant could not be loaded. Please try again later.');
}
if (!$restaurant) {
    http_response_code(404);
    exit('Restaurant not found.');
}

$values = [
    'name' => (string) $restaurant['name'],
    'cuisine' => (string) $restaurant['cuisine'],
    'address' => (string) $restaurant['address'],
    'phone' => (string) ($restaurant['phone'] ?? ''),
    'status' => (string) $restaurant['status'],
    'description' => (string) ($restaurant['description'] ?? ''),
];
$errors = [];
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);

    foreach (['name', 'cuisine', 'address', 'phone', 'status', 'description'] as $field) {
        $value = $_POST[$field] ?? '';
        $values[$field] = is_string($value) ? trim($value) : '';
    }

    foreach (['name' => 'Restaurant name', 'cuisine' => 'Category / cuisine', 'address' => 'Address'] as $field => $label) {
        if ($values[$field] === '') {
            $errors[$field] = $label . ' is required.';
        }
    }
    foreach (['name' => 255, 'cuisine' => 255, 'address' => 500, 'phone' => 50, 'description' => 2000] as $field => $limit) {
        $characterCount = preg_match_all('/./us', $values[$field]);
        if ($characterCount === false) {
            $errors[$field] = 'Enter valid text for ' . $field . '.';
        } elseif ($characterCount > $limit) {
            $errors[$field] = ucfirst($field) . ' must be ' . $limit . ' characters or fewer.';
        }
    }
    if (!in_array($values['status'], ['Active', 'Archived'], true)) {
        $errors['status'] = 'Choose a valid restaurant status.';
    }

    if (!$errors) {
        try {
            updateRestaurant($pdo, $restaurantId, $values);
            header('Location: view.php?id=' . $restaurantId, true, 303);
            exit;
        } catch (Throwable $error) {
            error_log((string) $error);
            $formError = 'The restaurant could not be updated. Please try again.';
        }
    }
}

$h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>

<main class="page-container">
    <a class="back-link" href="view.php?id=<?= $restaurantId ?>">&larr; Back to Restaurant</a>

    <div class="page-heading">
        <div>
            <h1>Edit Restaurant</h1>
            <p class="subtitle">Update the restaurant’s profile information. Fields marked * are required.</p>
        </div>
    </div>

    <hr class="section-divider">

    <?php if ($formError !== ''): ?>
        <p class="secondary-text" role="alert"><?= $h($formError) ?></p>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div role="alert" aria-label="Please correct the form errors">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= $h($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= $h(csrfToken()) ?>">
        <div class="form-grid">
            <div>
                <label for="name">Restaurant name *</label>
                <input type="text" id="name" name="name" value="<?= $h($values['name']) ?>"
                    required maxlength="255">
            </div>

            <div>
                <label for="cuisine">Category / cuisine *</label>
                <input type="text" id="cuisine" name="cuisine" value="<?= $h($values['cuisine']) ?>"
                    required maxlength="255">
            </div>

            <div class="full-width">
                <label for="address">Address *</label>
                <input type="text" id="address" name="address" value="<?= $h($values['address']) ?>"
                    required maxlength="500">
            </div>

            <div>
                <label for="phone">Phone</label>
                <input type="tel" id="phone" name="phone" value="<?= $h($values['phone']) ?>" maxlength="50">
            </div>

            <div>
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    <option value="Active" <?= $values['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Archived" <?= $values['status'] === 'Archived' ? 'selected' : '' ?>>Archived</option>
                </select>
            </div>

            <div class="full-width">
                <label for="description">Description</label>
                <textarea id="description" name="description" maxlength="2000"><?= $h($values['description']) ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <button class="button button-primary" type="submit">Save Changes</button>
            <a class="button" href="view.php?id=<?= $restaurantId ?>">Cancel</a>
        </div>
    </form>

    <footer class="site-footer">Craving Index</footer>
</main>
</body>
</html>
