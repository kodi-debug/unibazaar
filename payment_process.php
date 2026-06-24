<?php
// payment_process.php
require 'config.php';
session_start();

$payment_complete = false;
$error_msg = '';

$mock_buyer_id = 1; 
$mock_user_id = 1;  

// DYNAMIC: Read directly from the calculated cart session total
$total_amount = isset($_SESSION['cart_total']) ? floatval($_SESSION['cart_total']) : 0.00;

// Security Guard: Prevent access to checkout if cart amount is zero
if ($total_amount <= 0 && !isset($_POST['execute_payment'])) {
    header("Location: Index.php?page=cart");
    exit;
}

if (isset($_POST['execute_payment'])) {
    $method = $_POST['payment_method']; 
    $order_code = 'ORD' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
    $tx_ref = 'TXN' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 12));

    try {
        $pdo->beginTransaction();

        $stmt_order = $pdo->prepare("INSERT INTO orders (order_code, user_id, total) VALUES (?, ?, ?)");
        $stmt_order->execute([$order_code, $mock_user_id, $total_amount]);
        $order_id = $pdo->lastInsertId();

        $stmt_pay = $pdo->prepare("INSERT INTO Payment (order_id, buyer_id, payment_method, payment_status, amount_paid, transaction_ref) VALUES (?, ?, ?, 'Success', ?, ?)");
        $stmt_pay->execute([$order_id, $mock_buyer_id, $method, $total_amount, $tx_ref]);

        $pdo->commit();
        $payment_complete = true;

        // CRITICAL STEP: Clear out the shopping cart once payment goes through successfully
        unset($_SESSION['cart']);
        unset($_SESSION['cart_total']);

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_msg = "Transaction declined: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Secure Gateway Checkouts</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        function togglePaymentFields(method) {
            document.getElementById('qr_view').style.display = method === 'QR Code' ? 'block' : 'none';
            document.getElementById('bank_view').style.display = method === 'Online Banking' ? 'block' : 'none';
        }
    </script>
</head>
<body class="bg-gray-100 font-sans min-h-screen flex items-center justify-center px-4">

    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border overflow-hidden">
        <div class="bg-slate-900 p-6 text-white text-center">
            <h2 class="text-xl font-bold tracking-wide">UniBaazar Secure Gateway</h2>
            <p class="text-sm text-slate-400 mt-1">Transaction Processing Engine</p>
        </div>

        <div class="p-6">
            <?php if ($payment_complete): ?>
                <div class="text-center py-6 space-y-4">
                    <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-3xl font-bold">✓</div>
                    <h3 class="text-2xl font-bold text-gray-800">Payment Processed!</h3>
                    <p class="text-sm text-gray-500">The parameters were safely recorded across the orders & payments database architecture.</p>
                    <div class="bg-gray-50 p-4 rounded-xl text-left text-xs font-mono text-gray-600 space-y-1">
                        <p><strong>Total Authorized:</strong> RM <?= number_format($total_amount, 2) ?></p>
                        <p><strong>Payment Status:</strong> Success</p>
                    </div>
                    <a href="Index.php" class="block bg-slate-900 text-white font-medium py-2 rounded-xl mt-4 text-center">Return to Marketplace</a>
                </div>
            <?php else: ?>
                <?php if ($error_msg): ?>
                    <div class="bg-red-50 text-red-700 p-3 rounded mb-4 text-sm font-semibold"><?= $error_msg ?></div>
                <?php endif; ?>

                <div class="mb-6 p-4 bg-slate-50 border rounded-xl flex justify-between items-center">
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider">Subtotal Due</p>
                        <p class="text-2xl font-black text-gray-800">RM <?= number_format($total_amount, 2) ?></p>
                    </div>
                    <span class="text-xs px-2.5 py-1 bg-blue-100 text-blue-700 font-bold rounded-full">Test Mode</span>
                </div>

                <form method="POST" action="" class="space-y-6">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">Select Settlement Channel</label>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="border p-4 rounded-xl flex flex-col items-center gap-2 cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="payment_method" value="QR Code" checked onclick="togglePaymentFields('QR Code')">
                                <span class="text-sm font-bold text-gray-800">DuitNow QR</span>
                            </label>
                            <label class="border p-4 rounded-xl flex flex-col items-center gap-2 cursor-pointer hover:bg-gray-50">
                                <input type="radio" name="payment_method" value="Online Banking" onclick="togglePaymentFields('Online Banking')">
                                <span class="text-sm font-bold text-gray-800">FPX Banking</span>
                            </label>
                        </div>
                    </div>

                    <div id="qr_view" class="block border border-dashed rounded-xl p-6 text-center bg-zinc-50 space-y-3">
                        <div class="w-32 h-32 mx-auto bg-white border p-2 flex items-center justify-center shadow-inner">
                            <div class="grid grid-cols-4 gap-1 w-full h-full opacity-60">
                                <?php for($i=0; $i<16; $i++): ?>
                                    <div class="<?= (($i + rand(0,4)) % 2 == 0) ? 'bg-black' : 'bg-white' ?>"></div>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p class="text-xs text-gray-400 font-medium">Scan code using your preferred banking application to execute framework checks.</p>
                    </div>

                    <div id="bank_view" class="hidden space-y-2">
                        <label class="block text-sm font-bold text-gray-700">Choose Financial Institution</label>
                        <select class="w-full p-2.5 border rounded-xl bg-white text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                            <option value="Maybank2u">Maybank2u</option>
                            <option value="CIMB Clicks">CIMB Clicks</option>
                            <option value="Bank Islam">Bank Islam</option>
                            <option value="Public Bank">Public Bank</option>
                        </select>
                    </div>

                    <button type="submit" name="execute_payment" class="w-full bg-emerald-600 text-white font-bold py-3 rounded-xl transition-colors hover:bg-emerald-700 shadow-md">Complete Checkout Verification</button>
                    <a href="Index.php?page=cart" class="block text-center text-sm text-gray-500 hover:text-gray-800">Cancel & Return to Cart</a>
                </form>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>