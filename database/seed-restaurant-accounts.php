<?php
// Run from the repository root after setup-database.sql:
// php database/seed-restaurant-accounts.php
// Adds only the three fictional restaurant demo accounts and subscriptions.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this setup script from the terminal.');
}

$path = __DIR__ . '/craving-index.db';
if (!is_file($path)) {
    fwrite(STDERR, "Run setup-database.sql first.\n");
    exit(1);
}

$demoAccounts = [
    ['username' => 'canyon_owner', 'email' => 'canyon_owner@example.com', 'password' => 'CanyonKitchen2026!', 'restaurant' => 'Canyon Kitchen'],
    ['username' => 'copper_owner', 'email' => 'copper_owner@example.com', 'password' => 'CopperGrill2026!', 'restaurant' => 'The Copper Grill'],
    ['username' => 'sakura_owner', 'email' => 'sakura_owner@example.com', 'password' => 'SakuraRoll2026!', 'restaurant' => 'Sakura Roll House'],
];

$pdo = null;
try {
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->beginTransaction();

    $findRestaurant = $pdo->prepare('SELECT restaurant_id FROM restaurants WHERE name = ? COLLATE NOCASE');
    $findUser = $pdo->prepare('SELECT user_id, username, email, role FROM users WHERE username = ? COLLATE NOCASE OR email = ? COLLATE NOCASE');
    $findAccount = $pdo->prepare('SELECT user_id FROM restaurant_accounts WHERE restaurant_id = ?');
    $findUserRestaurant = $pdo->prepare('SELECT restaurant_id FROM restaurant_accounts WHERE user_id = ?');
    $insertUser = $pdo->prepare('INSERT INTO users(username, email, password_hash, role) VALUES (?, ?, ?, \'user\')');
    $insertAccount = $pdo->prepare('INSERT INTO restaurant_accounts(user_id, restaurant_id) VALUES (?, ?)');
    $insertSubscription = $pdo->prepare(
        "INSERT INTO restaurant_subscriptions(restaurant_id, status, monthly_amount)
         VALUES (?, 'Active', 25.00)
         ON CONFLICT(restaurant_id) DO NOTHING"
    );

    foreach ($demoAccounts as $account) {
        $findRestaurant->execute([$account['restaurant']]);
        $restaurantId = $findRestaurant->fetchColumn();
        if ($restaurantId === false) {
            throw new RuntimeException('Required demo restaurant not found: ' . $account['restaurant']);
        }
        $restaurantId = (int) $restaurantId;

        $findUser->execute([$account['username'], $account['email']]);
        $userRows = $findUser->fetchAll();
        if (count($userRows) > 1) {
            throw new RuntimeException('The demo username and email belong to different users: ' . $account['username']);
        }
        if ($userRows) {
            $user = $userRows[0];
            if (strcasecmp($user['username'], $account['username']) !== 0 || strcasecmp($user['email'], $account['email']) !== 0 || $user['role'] !== 'user') {
                throw new RuntimeException('Existing user conflicts with demo account ' . $account['username'] . '; no existing user was changed.');
            }
            $userId = (int) $user['user_id'];
        } else {
            $insertUser->execute([
                $account['username'],
                $account['email'],
                password_hash($account['password'], PASSWORD_DEFAULT),
            ]);
            $userId = (int) $pdo->lastInsertId();
        }

        $findUserRestaurant->execute([$userId]);
        $mappedRestaurantId = $findUserRestaurant->fetchColumn();
        if ($mappedRestaurantId !== false && (int) $mappedRestaurantId !== $restaurantId) {
            throw new RuntimeException('Existing restaurant account is mapped to a different restaurant: ' . $account['username']);
        }
        $findAccount->execute([$restaurantId]);
        $ownerUserId = $findAccount->fetchColumn();
        if ($ownerUserId !== false && (int) $ownerUserId !== $userId) {
            throw new RuntimeException('A different account already manages ' . $account['restaurant'] . '.');
        }
        if ($mappedRestaurantId === false) {
            $insertAccount->execute([$userId, $restaurantId]);
        }

        // Existing subscription status and monthly amount are left as configured.
        $insertSubscription->execute([$restaurantId]);
    }

    if ($pdo->query('PRAGMA foreign_key_check')->fetchAll()) {
        throw new RuntimeException('Foreign-key check failed.');
    }
    $pdo->commit();
    echo "Restaurant demo accounts are ready.\n";
    foreach ($demoAccounts as $account) {
        echo $account['username'] . ' / ' . $account['password'] . "\n";
    }
    echo "Subscriptions use fictional $25.00 monthly demo amounts; no payment is collected.\n";
} catch (Throwable $error) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
