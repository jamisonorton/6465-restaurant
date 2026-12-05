<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$currentPath = $_SERVER['SCRIPT_NAME'];
$isAdmin = isset($user['role']) && $user['role'] === 'admin';
$isRestaurantAccount = isset($user['role']) && $user['role'] === 'restaurant';

function navLinkClasses(string $page, string $currentPath): string
{
    return $page === $currentPath
        ? 'border-b-2 border-gray-900 pb-1 font-bold text-gray-900'
        : 'text-gray-800 hover:text-gray-600';
}
?>

<nav class="flex items-center justify-between bg-gray-100 px-8 py-6">
  <a href="/index.php" class="text-xl font-bold text-gray-900">
    Craving Index
  </a>

  <ul class="flex items-center gap-7 text-sm">
    <li>
      <a href="<?= $isRestaurantAccount ? '/restaurant/index.php' : '/index.php' ?>"
         class="<?= navLinkClasses($isRestaurantAccount ? '/restaurant/index.php' : '/index.php', $currentPath) ?>"
         <?= $currentPath === ($isRestaurantAccount ? '/restaurant/index.php' : '/index.php') ? 'aria-current="page"' : '' ?>>
        <?= $isRestaurantAccount ? 'Restaurant Dashboard' : 'Home' ?>
      </a>
    </li>
    <?php if (!$isRestaurantAccount): ?>
      <li>
        <a href="/restaurants/index.php" class="<?= navLinkClasses('/restaurants/index.php', $currentPath) ?>"
           <?= $currentPath === '/restaurants/index.php' ? 'aria-current="page"' : '' ?>>
          <?= $isAdmin ? 'Manage restaurants' : 'Browse restaurants' ?>
        </a>
      </li>
    <?php endif; ?>
    <li>
      <a href="<?= $isRestaurantAccount ? '/menu/index.php?restaurant_id=' . (int) $user['restaurant_id'] : '/menu/index.php' ?>" class="<?= navLinkClasses('/menu/index.php', $currentPath) ?>"
         <?= $currentPath === '/menu/index.php' ? 'aria-current="page"' : '' ?>>
        <?= ($isAdmin || $isRestaurantAccount) ? 'Manage menu' : 'Browse menu' ?>
      </a>
    </li>
    <?php if ($isAdmin): ?>
      <li>
        <a href="/admin/index.php" class="<?= navLinkClasses('/admin/index.php', $currentPath) ?>"
           <?= $currentPath === '/admin/index.php' ? 'aria-current="page"' : '' ?>>
          Admin Dashboard
        </a>
      </li>
    <?php endif; ?>
    <li>
      <a href="/customer/customer_profile.php" class="<?= navLinkClasses('/customer/customer_profile.php', $currentPath) ?>"
         <?= $currentPath === '/customer/customer_profile.php' ? 'aria-current="page"' : '' ?>>
        My Profile
      </a>
    </li>
    <li class="border-l border-gray-300 pl-6">
      <form action="/security/logout.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="text-gray-800 hover:text-gray-600">Log out</button>
      </form>
    </li>
  </ul>
</nav>
