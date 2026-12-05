<?php
// Run from the repository root: php database/seed-database.php
// Fictional classroom data only. No records are deleted or overwritten.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this setup script from the terminal.');
}

$path = __DIR__ . '/craving-index.db';
if (!is_file($path)) {
    fwrite(STDERR, "Run setup-database.sql first.\n");
    exit(1);
}

$pdo = null;
try {
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->beginTransaction();
    $tables = [
        'users', 'restaurants', 'restaurant_accounts', 'restaurant_subscriptions',
        'menu_items', 'restaurant_featured_items', 'reviews', 'menu_item_votes', 'restaurant_follows',
    ];
    foreach ($tables as $table) {
        // Table names come only from the fixed list above.
        if ((int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== 0) {
            throw new RuntimeException('Seed stopped: all seed tables must be empty. Existing data was preserved.');
        }
    }

    $userInsert = $pdo->prepare(
        'INSERT INTO users(user_id, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)'
    );
    for ($i = 1; $i <= 20; $i++) {
        $username = $i === 1 ? 'bsmith' : ($i === 2 ? 'pjones' : sprintf('demo%02d', $i));
        $password = $i === 1 ? 'mysecret' : ($i === 2 ? 'acrobat' : 'ClassDemo2026!');
        $role = $i === 1 ? 'admin' : 'user';
        $userInsert->execute([$i, $username, $username . '@example.com', password_hash($password, PASSWORD_DEFAULT), $role]);
    }

    $restaurantDemoAccounts = [
        [21, 'canyon_owner', 'canyon_owner@example.com', 'CanyonKitchen2026!', 1],
        [22, 'copper_owner', 'copper_owner@example.com', 'CopperGrill2026!', 2],
        [23, 'sakura_owner', 'sakura_owner@example.com', 'SakuraRoll2026!', 3],
    ];
    foreach ($restaurantDemoAccounts as [$userId, $username, $email, $password, $restaurantId]) {
        $userInsert->execute([$userId, $username, $email, password_hash($password, PASSWORD_DEFAULT), 'user']);
    }

    $names = [
        'Canyon Kitchen', 'The Copper Grill', 'Sakura Roll House', 'Casa Verde Cantina',
        'Juniper & Stone', 'Smoke & Oak BBQ', 'Maple Morning Cafe', 'Summit Slice',
        'Green Fork', 'Desert Noodle', 'Aspen Table', 'Riverbend Tacos',
        'Orchard Oven', 'Cedar Bowl', 'Bluebird Bistro', 'Trailside Deli',
        'Golden Waffle', 'Silver Spoon', 'Pinecone Pizza', 'Valley Garden'
    ];
    $cuisines = [
        'American', 'Burgers', 'Japanese', 'Mexican', 'American', 'BBQ',
        'Breakfast', 'Pizza', 'Vegetarian', 'Asian', 'American', 'Mexican',
        'Bakery', 'Mediterranean', 'French', 'Sandwiches', 'Breakfast',
        'American', 'Pizza', 'Vegetarian'
    ];
    $restaurantInsert = $pdo->prepare(
        'INSERT INTO restaurants(restaurant_id, name, cuisine, address, phone, description) VALUES (?, ?, ?, ?, ?, ?)'
    );
    for ($i = 1; $i <= 20; $i++) {
        $address = $i === 1 ? '123 Example Street, Salt Lake City, UT 84101'
            : (100 + $i) . ' Fictional Avenue, Salt Lake City, UT 84101';
        $phone = $i === 1 ? '(801) 555-0142' : sprintf('(801) 555-%04d', 100 + $i);
        $description = $i === 1
            ? 'A casual neighborhood restaurant serving burgers, sandwiches, and fresh salads.'
            : 'Fictional classroom restaurant featuring ' . strtolower($cuisines[$i - 1]) . ' dishes.';
        $restaurantInsert->execute([$i, $names[$i - 1], $cuisines[$i - 1], $address, $phone, $description]);
    }

    $accountInsert = $pdo->prepare(
        'INSERT INTO restaurant_accounts(user_id, restaurant_id) VALUES (?, ?)'
    );
    $subscriptionInsert = $pdo->prepare(
        'INSERT INTO restaurant_subscriptions(restaurant_id, status, monthly_amount) VALUES (?, ?, ?)'
    );
    foreach ($restaurantDemoAccounts as [$userId, $_username, $_email, $_password, $restaurantId]) {
        $accountInsert->execute([$userId, $restaurantId]);
        // Fictional demo rate only; the app does not collect payments.
        $subscriptionInsert->execute([$restaurantId, 'Active', '25.00']);
    }

    // IDs 1-3 retain the current menu prototype's Canyon Kitchen examples.
    $itemInsert = $pdo->prepare(
        'INSERT INTO menu_items(item_id, restaurant_id, item_name, category, price, description) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $itemInsert->execute([1, 1, 'Signature Truffle Burger', 'Entrées', '18.50', 'House-ground beef, truffle aioli, aged cheddar.']);
    $itemInsert->execute([2, 1, 'Roasted Tomato Soup', 'Starters', '9.00', 'Slow-roasted tomatoes with basil cream.']);
    $itemInsert->execute([3, 1, 'Crispy Brussels Sprouts', 'Sides', '8.50', 'Crispy sprouts, lemon, parmesan.']);
    $dishes = ['House Burger', 'Vegetable Roll', 'Roasted Vegetable Tacos', 'Grilled Chicken Bowl',
        'Smoked Brisket Plate', 'Breakfast Sandwich', 'Margherita Pizza', 'Garden Salad',
        'Ginger Noodles', 'Mushroom Pasta', 'Black Bean Tacos', 'Apple Tart',
        'Falafel Bowl', 'Vegetable Crepe', 'Turkey Sandwich', 'Berry Waffle',
        'Seasonal Soup', 'Pesto Pizza', 'Harvest Bowl'];
    $itemId = 4;
    for ($restaurantId = 2; $restaurantId <= 20; $restaurantId++) {
        $itemInsert->execute([$itemId++, $restaurantId, $dishes[$restaurantId - 2], 'Main dishes',
            number_format(11 + ($restaurantId % 7) + 0.50, 2, '.', ''), 'Fictional sample dish prepared with seasonal ingredients.']);
        $itemInsert->execute([$itemId++, $restaurantId, 'House Side Salad', 'Sides', '6.00', 'Mixed greens with house dressing.']);
    }

    $reviewInsert = $pdo->prepare('INSERT INTO reviews(item_id, user_id, rating, review_text) VALUES (?, ?, ?, ?)');
    $reviewInsert->execute([1, 2, 5, 'Rich and perfectly cooked.']);
    $reviewInsert->execute([1, 3, 4, 'Great burger, a little salty.']);
    $reviewInsert->execute([2, 4, 5, 'Comforting and flavorful.']);
    $reviewInsert->execute([2, 5, 3, 'A bit too creamy for me.']);
    $reviewInsert->execute([3, 6, 4, 'Loved the crispy texture.']);
    $comments = [3 => 'Enjoyable dish, though the seasoning could be improved.',
        4 => 'Fresh ingredients and a satisfying portion.', 5 => 'Excellent flavor; I would order this again.'];
    for ($id = 4; $id <= 41; $id++) {
        $rating = 3 + ($id % 3);
        $reviewInsert->execute([$id, 2 + ($id % 19), $rating, $comments[$rating]]);
    }

    $followInsert = $pdo->prepare('INSERT INTO restaurant_follows(user_id, restaurant_id) VALUES (?, ?)');
    for ($restaurantId = 1; $restaurantId <= 20; $restaurantId++) {
        $firstUser = 2 + (($restaurantId - 1) % 19);
        $secondUser = 2 + ($restaurantId % 19);
        $followInsert->execute([$firstUser, $restaurantId]);
        $followInsert->execute([$secondUser, $restaurantId]);
    }

    $expected = [
        'users' => 23,
        'restaurants' => 20,
        'restaurant_accounts' => 3,
        'restaurant_subscriptions' => 3,
        'menu_items' => 41,
        'restaurant_featured_items' => 0,
        'reviews' => 43,
        'menu_item_votes' => 0,
        'restaurant_follows' => 40,
    ];
    foreach ($expected as $table => $count) {
        if ((int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== $count) {
            throw new RuntimeException('Unexpected row count for ' . $table);
        }
    }
    if ($pdo->query('PRAGMA foreign_key_check')->fetchAll()) {
        throw new RuntimeException('Foreign-key check failed.');
    }
    $demoCredentials = [
        'bsmith' => 'mysecret',
        'pjones' => 'acrobat',
        'canyon_owner' => 'CanyonKitchen2026!',
        'copper_owner' => 'CopperGrill2026!',
        'sakura_owner' => 'SakuraRoll2026!',
    ];
    foreach ($demoCredentials as $username => $password) {
        $check = $pdo->prepare('SELECT password_hash FROM users WHERE username = ?');
        $check->execute([$username]);
        if (!password_verify($password, $check->fetchColumn())) {
            throw new RuntimeException('Test account password verification failed.');
        }
    }
    $pdo->commit();
    echo "Sample data created successfully.\n";
    foreach ($expected as $table => $count) {
        echo "$table: $count rows\n";
    }
    echo "Foreign keys: passed\nRequired account password verification: passed\n";
    echo "bsmith (admin) / mysecret\npjones (user) / acrobat\n";
    echo "canyon_owner / CanyonKitchen2026!\ncopper_owner / CopperGrill2026!\nsakura_owner / SakuraRoll2026!\n";
    echo "Restaurant account monthly rates are fictional demo values; no payment is collected.\n";
} catch (Throwable $error) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
