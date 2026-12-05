<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../repositories/userPDO.php';
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();

if (isset($_SESSION['user_id'])) {
    $currentUser = requireLogin(openDatabase());
    header('Location: ' . ($currentUser['role'] === 'restaurant' ? '/restaurant/index.php' : '/index.php'), true, 303);
    exit;
}

$error = '';
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken($_POST);

    $pdo = openDatabase();
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : 'login';

    if ($action === 'change_password') {
        $login = isset($_POST['change_login']) && is_string($_POST['change_login'])
            ? trim($_POST['change_login'])
            : '';
        $currentPassword = isset($_POST['current_password']) && is_string($_POST['current_password'])
            ? $_POST['current_password']
            : '';
        $newPassword = isset($_POST['new_password']) && is_string($_POST['new_password'])
            ? $_POST['new_password']
            : '';
        $confirmPassword = isset($_POST['confirm_password']) && is_string($_POST['confirm_password'])
            ? $_POST['confirm_password']
            : '';
        $user = $login !== '' ? findUserByLogin($pdo, $login) : null;

        if (!$user || $user['status'] !== 'Active' || !password_verify($currentPassword, $user['password_hash'])) {
            $error = 'Unable to change password. Check your username/email and current password.';
        } elseif (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            $error = 'The new password must be between 8 and 72 bytes.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'The new password and confirmation do not match.';
        } else {
            updateUserPasswordHash($pdo, (int) $user['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
            $notice = 'Password changed. You can now log in with your new password.';
        }
    } else {
        $login = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $user = $login !== '' ? findUserByLogin($pdo, $login) : null;

        if (!$user || $user['status'] !== 'Active' || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } else {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                updateUserPasswordHash(
                    $pdo,
                    (int) $user['user_id'],
                    password_hash($password, PASSWORD_DEFAULT)
                );
            }

            if (!session_regenerate_id(true)) {
                throw new RuntimeException('Unable to regenerate the authenticated session ID.');
            }
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['display_name'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['last_activity'] = time();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: ' . ($user['role'] === 'restaurant' ? '/restaurant/index.php' : '/index.php'), true, 303);
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="min-h-[70vh] flex items-center justify-center px-4 py-12 bg-gray-50">
  <div class="w-full max-w-md bg-white rounded-lg shadow p-8">
    <h1 class="text-2xl font-bold text-center mb-1">Welcome back</h1>
    <p class="text-center text-gray-600 mb-6">Log in to manage your restaurant menu, review dishes, or follow restaurants.</p>

    <?php if ($error !== ''): ?>
      <p class="mb-4 text-red-700" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif ($notice !== ''): ?>
      <p class="mb-4 text-green-700" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif (isset($_GET['expired'])): ?>
      <p class="mb-4 text-red-700" role="alert">Your session expired. Please log in again.</p>
    <?php elseif (isset($_GET['inactive'])): ?>
      <p class="mb-4 text-red-700" role="alert">This account is no longer active.</p>
    <?php elseif (isset($_GET['logged_out'])): ?>
      <p class="mb-4 text-green-700" role="status">You have been logged out.</p>
    <?php endif; ?>

    <form action="/security/login.php" method="post" class="space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="action" value="login">

      <div>
        <label for="email" class="block text-sm font-medium mb-1">Email or username</label>
        <input id="email" name="email" type="text" required autocomplete="username"
          class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-600">
      </div>

      <div>
        <label for="password" class="block text-sm font-medium mb-1">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password"
          class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-600">
      </div>

      <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-semibold rounded py-2">
        Log In
      </button>
    </form>

    <details class="mt-6 border-t pt-4">
      <summary class="cursor-pointer font-semibold">Change your password</summary>
      <form action="/security/login.php" method="post" class="mt-4 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="change_password">

        <div>
          <label for="change_login" class="block text-sm font-medium mb-1">Email or username</label>
          <input id="change_login" name="change_login" type="text" required autocomplete="username"
            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-600">
        </div>

        <div>
          <label for="current_password" class="block text-sm font-medium mb-1">Current password</label>
          <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-600">
        </div>

        <div>
          <label for="new_password" class="block text-sm font-medium mb-1">New password</label>
          <input id="new_password" name="new_password" type="password" minlength="8" maxlength="72" required
            autocomplete="new-password" class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-600">
        </div>

        <div>
          <label for="confirm_password" class="block text-sm font-medium mb-1">Confirm new password</label>
          <input id="confirm_password" name="confirm_password" type="password" minlength="8" maxlength="72" required
            autocomplete="new-password" class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-600">
        </div>

        <button type="submit" class="w-full border border-red-600 text-red-700 hover:bg-red-50 font-semibold rounded py-2">
          Update Password
        </button>
      </form>
    </details>

    <p class="text-center text-xs text-gray-400 mt-6">
      Admin, customer, and restaurant accounts sign in here.
    </p>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
