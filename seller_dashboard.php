<?php
// seller_dashboard.php
require 'config.php';
session_start();

$message = '';

// Handle Seller Registration
if (isset($_POST['register_seller'])) {
    $user_id = $_POST['user_id'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    // Note: 'role' and 'email' parameters are accepted from the form input.
    // If your production table needs to store them, run: ALTER TABLE users ADD COLUMN email VARCHAR(100), ADD COLUMN role VARCHAR(50);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (id, username, password) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $username, $password]);
        $message = "Seller registration complete! Proceed to login.";
    } catch (Exception $e) {
        $message = "Registration failed: " . $e->getMessage();
    }
}

// Handle Seller Login
if (isset($_POST['login_seller'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['seller_logged_in'] = true;
        $_SESSION['seller_id'] = $user['id'];
        $_SESSION['seller_username'] = $user['username'];
    } else {
        $message = "Invalid Username or Password.";
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: seller_dashboard.php");
    exit;
}

// Fetch Seller Inventory if Logged In
if (isset($_SESSION['seller_logged_in'])) {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.user_id = ?");
    $stmt->execute([$_SESSION['seller_id']]);
    $my_products = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Seller Center - UniBaazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen font-sans">

<?php if (!isset($_SESSION['seller_logged_in'])): ?>
    <div class="max-w-md mx-auto pt-10 px-4 mb-16">
        <div class="bg-white p-8 rounded-xl shadow-md border border-gray-200">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Seller Center</h2>
            <?php if ($message): ?>
                <div class="bg-blue-50 text-blue-700 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-4">
                <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Login</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Username</label>
                    <input type="text" name="username" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Password</label>
                    <input type="password" name="password" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <button type="submit" name="login_seller" class="w-full bg-emerald-600 text-white py-2 rounded-md font-semibold hover:bg-emerald-700">Enter Dashboard</button>
            </form>

            <form action="" method="POST" class="space-y-4 mt-10 pt-6 border-t border-gray-200">
                <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Register Seller Account</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Account ID (Numeric Key)</label>
                    <input type="number" name="user_id" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Username</label>
                    <input type="text" name="username" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Email Address</label>
                    <input type="email" name="email" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Role Designation</label>
                    <select name="role" class="w-full mt-1 p-2 border rounded-md bg-white">
                        <option value="Seller">Standard Seller</option>
                        <option value="Student-Seller">Student Contributor</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Password</label>
                    <input type="password" name="password" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <button type="submit" name="register_seller" class="w-full bg-gray-800 text-white py-2 rounded-md font-semibold hover:bg-gray-900">Register</button>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="p-8">
        <div class="flex justify-between items-center mb-8 bg-white p-4 rounded-xl shadow-sm border">
            <h1 class="text-2xl font-bold text-gray-800">Merchant Terminal</h1>
            <div class="flex items-center gap-4">
                <span class="text-gray-600 font-medium">Active: User #<?= $_SESSION['seller_id'] ?> (<?= htmlspecialchars($_SESSION['seller_username']) ?>)</span>
                <a href="payment_process.php" target="_blank" class="text-sm bg-blue-600 text-white px-3 py-1.5 rounded-md font-medium hover:bg-blue-700">Launch Payment UI</a>
                <a href="?logout=1" class="text-sm bg-red-50 text-red-600 px-3 py-1.5 rounded-md font-medium hover:bg-red-100">Logout</a>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border p-6">
            <h2 class="text-xl font-bold mb-4 text-gray-800">My Registered Inventory Listings</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach($my_products as $prod): ?>
                    <div class="border rounded-lg p-4 bg-gray-50 flex flex-col justify-between">
                        <div>
                            <span class="text-xs font-bold text-blue-600 uppercase tracking-wide"><?= htmlspecialchars($prod['category_name']) ?></span>
                            <h4 class="text-lg font-bold text-gray-900 mt-1"><?= htmlspecialchars($prod['title']) ?></h4>
                            <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($prod['description']) ?></p>
                        </div>
                        <div class="mt-4 pt-2 border-t flex justify-between items-center">
                            <span class="text-lg font-black text-gray-900">RM <?= number_format($prod['price'], 2) ?></span>
                            <span class="text-xs px-2 py-0.5 bg-gray-200 rounded font-semibold text-gray-700"><?= $prod['item_type'] ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if(empty($my_products)): ?>
                    <p class="text-gray-400 text-sm py-4 col-span-3 text-center">No active item listings assigned to this account profile yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

</body>
</html>