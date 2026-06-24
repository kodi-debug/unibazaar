<?php
// admin_dashboard.php
require 'config.php';
session_start();

$message = '';

// Handle Admin Registration
if (isset($_POST['register_admin'])) {
    $admin_id = $_POST['admin_id'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("INSERT INTO admin (id, username, password) VALUES (?, ?, ?)");
        $stmt->execute([$admin_id, $username, $password]);
        $message = "Admin registered successfully! You can now log in.";
    } catch (Exception $e) {
        $message = "Registration failed: " . $e->getMessage();
    }
}

// Handle Admin Login
if (isset($_POST['login_admin'])) {
    $admin_id = $_POST['admin_id'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $admin['username'];
    } else {
        $message = "Invalid Admin ID or Password.";
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin_dashboard.php");
    exit;
}

// Fetch Metrics if Logged In
if (isset($_SESSION['admin_logged_in'])) {
    // Calculate total profit from completed payments
    $profit_stmt = $pdo->query("SELECT SUM(amount_paid) AS total_profit FROM Payment WHERE payment_status = 'Success'");
    $profit_res = $profit_stmt->fetch();
    $total_profit = $profit_res['total_profit'] ?? 0.00;

    // Fetch all payment entries
    $payments_stmt = $pdo->query("SELECT * FROM Payment ORDER BY payment_date DESC");
    $payments = $payments_stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Portal - UniBaazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen font-sans">

<?php if (!isset($_SESSION['admin_logged_in'])): ?>
    <div class="max-w-md mx-auto pt-16 px-4">
        <div class="bg-white p-8 rounded-xl shadow-md border border-gray-200">
            <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">Admin Access Portal</h2>
            <?php if ($message): ?>
                <div class="bg-blue-50 text-blue-700 p-3 rounded mb-4 text-sm"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-4">
                <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Login</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Admin ID</label>
                    <input type="number" name="admin_id" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Password</label>
                    <input type="password" name="password" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <button type="submit" name="login_admin" class="w-full bg-blue-600 text-white py-2 rounded-md font-semibold hover:bg-blue-700">Login</button>
            </form>

            <form action="" method="POST" class="space-y-4 mt-10 pt-6 border-t border-gray-200">
                <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Create Admin Account</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Desired Admin ID (Numeric)</label>
                    <input type="number" name="admin_id" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Username</label>
                    <input type="text" name="username" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600">Password</label>
                    <input type="password" name="password" required class="w-full mt-1 p-2 border rounded-md">
                </div>
                <button type="submit" name="register_admin" class="w-full bg-gray-800 text-white py-2 rounded-md font-semibold hover:bg-gray-900">Sign Up</button>
            </form>
        </div>
    </div>

<?php else: ?>
    <div class="p-8">
        <div class="flex justify-between items-center mb-8 bg-white p-4 rounded-xl shadow-sm border">
            <h1 class="text-2xl font-bold text-gray-800">Admin Dashboard Overview</h1>
            <div class="flex items-center gap-4">
                <span class="text-gray-600 font-medium">Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
                <a href="?logout=1" class="text-sm bg-red-100 text-red-600 px-3 py-1.5 rounded-md font-medium hover:bg-red-200">Sign Out</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <p class="text-sm font-medium text-gray-400 uppercase tracking-wider">Total Evaluated Profits</p>
                <p class="text-4xl font-bold text-emerald-600 mt-2">RM <?= number_format($total_profit, 2) ?></p>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-200">
                <p class="text-sm font-medium text-gray-400 uppercase tracking-wider">Processed Transactions</p>
                <p class="text-4xl font-bold text-blue-600 mt-2"><?= count($payments) ?> Logs</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-gray-50">
                <h3 class="text-lg font-bold text-gray-800">Master Payment Records</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-100 text-gray-600 text-xs uppercase font-semibold border-b">
                            <th class="p-4">Payment ID</th>
                            <th class="p-4">Order ID</th>
                            <th class="p-4">Buyer ID</th>
                            <th class="p-4">Method</th>
                            <th class="p-4">Amount</th>
                            <th class="p-4">Status</th>
                            <th class="p-4">Transaction Ref</th>
                            <th class="p-4">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        <?php foreach($payments as $pay): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="p-4 font-semibold">#<?= $pay['payment_id'] ?></td>
                                <td class="p-4">#<?= $pay['order_id'] ?></td>
                                <td class="p-4">#<?= $pay['buyer_id'] ?></td>
                                <td class="p-4"><span class="px-2 py-1 bg-gray-200 text-gray-800 rounded text-xs font-medium"><?= htmlspecialchars($pay['payment_method']) ?></span></td>
                                <td class="p-4 font-bold text-gray-900">RM <?= number_format($pay['amount_paid'], 2) ?></td>
                                <td class="p-4">
                                    <span class="px-2 py-1 rounded text-xs font-semibold <?= $pay['payment_status'] === 'Success' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' ?>">
                                        <?= htmlspecialchars($pay['payment_status']) ?>
                                    </span>
                                </td>
                                <td class="p-4 font-mono text-xs text-gray-500"><?= htmlspecialchars($pay['transaction_ref']) ?></td>
                                <td class="p-4 text-gray-500"><?= $pay['payment_date'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="8" class="p-8 text-center text-gray-400">No payment transactions found in system database.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

</body>
</html>