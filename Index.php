<?php

/**
 * UNIBAAZAR - Campus Thrift & Swap
 * Developed following MVC principles. This prototype file acts as the Controller and View
 * for demonstration purposes, with a fallback Model if the database isn't connected yet.
 */

// Start session to persist user state, session products, and user registration accounts
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
$host = 'localhost';
$dbname = 'unibaazar';
$username = 'root'; // Default XAMPP username
$password = '';     // Default XAMPP password

$dbConnected = false;
$products = [];
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$successMessage = '';
$errorMessage = '';

// --- CART INITIALIZATION ---
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}



// Check Database Connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbConnected = true;
} catch(PDOException $e) {
    $dbConnected = false;
}

// --- START OF INDEX.PHP CART CONTROLLER ---
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    $item_id = intval($_POST['product_id']);
    $item_title = htmlspecialchars($_POST['product_title']);
    $item_price = floatval($_POST['product_price']);
    $item_image = htmlspecialchars($_POST['product_image']);

    // Structure the item payload
    $_SESSION['cart'][] = [
        'id' => $item_id,
        'title' => $item_title,
        'price' => $item_price,
        'image' => $item_image
    ];
    
    // Redirect to prevent form re-submission on refresh
    header("Location: Index.php?page=cart");
    exit;
}

// Handle Remove from Cart
if (isset($_GET['action']) && $_GET['action'] === 'remove_item' && isset($_GET['index'])) {
    $index_to_remove = intval($_GET['index']);
    if (isset($_SESSION['cart'][$index_to_remove])) {
        unset($_SESSION['cart'][$index_to_remove]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Reset array keys
    }
    header("Location: Index.php?page=cart");
    exit;
}
// --- END OF CART CONTROLLER ---

// --- CONTROLLER: HANDLE REGISTER ACTION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $fullName = htmlspecialchars($_POST['full_name']);
    $email = htmlspecialchars($_POST['email']);
    $phone = htmlspecialchars($_POST['phone']);
    $plainPassword = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    if ($plainPassword !== $confirmPassword) {
        $errorMessage = "❌ Passwords do not match! Please try again.";
    } else {
        // Hash password for security
        $passwordHash = password_hash($plainPassword, PASSWORD_BCRYPT);

        if ($dbConnected) {
            try {
                // Check if email already exists in the Buyer table
                $checkStmt = $pdo->prepare("SELECT buyer_id FROM Buyer WHERE email = ?");
                $checkStmt->execute([$email]);
                if ($checkStmt->fetch()) {
                    $errorMessage = "❌ This email is already registered on campus!";
                } else {
                    // 1. Insert into Buyer table
                    $insertBuyer = "INSERT INTO Buyer (full_name, email, phone, password) VALUES (?, ?, ?, ?)";
                    $stmt = $pdo->prepare($insertBuyer);
                    $stmt->execute([$fullName, $email, $phone, $passwordHash]);

                    // 2. Also register into base users table for unified sessions
                    $insertUser = "INSERT INTO users (username, password) VALUES (?, ?)";
                    $stmtUser = $pdo->prepare($insertUser);
                    $stmtUser->execute([$email, $passwordHash]);

                    $successMessage = "🎉 Account created successfully! Please log in below.";
                    $page = 'login';
                }
            } catch(PDOException $e) {
                $errorMessage = "❌ Database registration error: " . $e->getMessage();
            }
        } else {
            // SANDBOX FALLBACK: Persist user registrations in the Session
            if (!isset($_SESSION['sandbox_users'])) {
                $_SESSION['sandbox_users'] = [];
            }

            if (isset($_SESSION['sandbox_users'][$email])) {
                $errorMessage = "❌ This email is already registered in Sandbox Mode!";
            } else {
                $_SESSION['sandbox_users'][$email] = [
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone,
                    'password_hash' => $passwordHash
                ];
                $successMessage = "🎉 Sandbox Account registered successfully! You can now log in.";
                $page = 'login';
            }
        }
    }
}

// --- CONTROLLER: HANDLE LOGIN ACTION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = htmlspecialchars($_POST['email']);
    $plainPassword = $_POST['password'];

    $loginSuccess = false;
    $userData = null;

    if ($dbConnected) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM Buyer WHERE email = ?");
            $stmt->execute([$email]);
            $buyer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($buyer && password_verify($plainPassword, $buyer['password'])) {
                $loginSuccess = true;
                $userData = [
                    'id' => $buyer['buyer_id'],
                    'name' => $buyer['full_name'],
                    'email' => $buyer['email'],
                    'phone' => $buyer['phone']
                ];
            }
        } catch(PDOException $e) {
            $errorMessage = "❌ Login query failed: " . $e->getMessage();
        }
    } else {
        // SANDBOX FALLBACK AUTHENTICATION
        // Default Mock Account
        if ($email === 'student.1465@unibaazar.edu.my' && $plainPassword === 'student123') {
            $loginSuccess = true;
            $userData = [
                'id' => 1465,
                'name' => 'Student #1465',
                'email' => $email,
                'phone' => '012-3456789'
            ];
        } 
        // Newly registered Sandbox Accounts
        elseif (isset($_SESSION['sandbox_users'][$email])) {
            $sandboxUser = $_SESSION['sandbox_users'][$email];
            if (password_verify($plainPassword, $sandboxUser['password_hash'])) {
                $loginSuccess = true;
                $userData = [
                    'id' => rand(1000, 9999),
                    'name' => $sandboxUser['full_name'],
                    'email' => $sandboxUser['email'],
                    'phone' => $sandboxUser['phone']
                ];
            }
        }
    }

    if ($loginSuccess && $userData) {
        $_SESSION['user_verified'] = true;
        $_SESSION['student_id'] = $userData['id'];
        $_SESSION['student_name'] = $userData['name'];
        $_SESSION['student_email'] = $userData['email'];
        $_SESSION['campus_zone'] = 'Universiti Malaysia Sabah (UMS)';
        $successMessage = "🔐 Secure Gate Verified. Welcome back, " . $userData['name'] . "!";
        $page = 'home';
    } else {
        $errorMessage = "❌ Invalid email or password credentials. Try again!";
    }
}

// --- CONTROLLER: HANDLE LOGOUT / DE-AUTHORIZATION ---
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['user_verified']);
    unset($_SESSION['student_id']);
    unset($_SESSION['student_name']);
    unset($_SESSION['student_email']);
    unset($_SESSION['campus_zone']);
    $successMessage = "👋 Logged out successfully. Your session was destroyed.";
    $page = 'home';
}

// --- CONTROLLER: HANDLE student verification post (Screenshot 1 Gate) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_student') {
    $_SESSION['user_verified'] = true;
    $_SESSION['student_name'] = htmlspecialchars($_POST['student_name']);
    $_SESSION['student_email'] = htmlspecialchars($_POST['student_email']);
    $_SESSION['campus_zone'] = htmlspecialchars($_POST['campus_zone']);
    $successMessage = "🔐 Fast Gate Access granted to " . $_SESSION['student_name'] . "!";
}

// --- CONTROLLER: HANDLE PRODUCT DISCARD/DELETE ACTION ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $deleteId = intval($_GET['id']);
    $deleted = false;

    if ($dbConnected) {
        try {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$deleteId]);
            $deleted = true;
        } catch(PDOException $e) {
            $errorMessage = "❌ Database deletion error: " . $e->getMessage();
        }
    }

    // Also clear from Session fallback tracking array
    if (isset($_SESSION['custom_products'])) {
        foreach ($_SESSION['custom_products'] as $key => $item) {
            if ($item['id'] == $deleteId) {
                unset($_SESSION['custom_products'][$key]);
                $_SESSION['custom_products'] = array_values($_SESSION['custom_products']);
                $deleted = true;
                break;
            }
        }
    }

    if ($deleted) {
        $successMessage = "🗑️ Listing discarded/deleted successfully!";
    } else {
        $errorMessage = "❌ Product listing could not be found or deleted.";
    }
    $page = 'sell';
}

// --- CONTROLLER: HANDLE SELL POST CREATION / EDIT UPDATE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'sell') {
    $productId = isset($_POST['product_id']) && !empty($_POST['product_id']) ? intval($_POST['product_id']) : null;
    
    $productData = [
        'title' => htmlspecialchars($_POST['title']),
        'description' => htmlspecialchars($_POST['description']),
        'price' => floatval($_POST['price']),
        'location' => htmlspecialchars($_POST['location']),
        'item_type' => htmlspecialchars($_POST['item_type']),
        'image' => !empty($_POST['image']) ? htmlspecialchars($_POST['image']) : 'https://images.unsplash.com/photo-1540518614846-7eded433c457?auto=format&fit=crop&w=500&q=80',
        'category_name' => htmlspecialchars($_POST['category']),
        'condition_type' => htmlspecialchars($_POST['condition'])
    ];

    if ($productId) {
        // UPDATE MODE
        $dbUpdated = false;
        if ($dbConnected) {
            try {
                $catStmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
                $catStmt->execute([$productData['category_name']]);
                $category = $catStmt->fetch(PDO::FETCH_ASSOC);
                $catId = $category ? $category['id'] : 1;

                $updateQuery = "UPDATE products SET title = ?, description = ?, price = ?, location = ?, item_type = ?, image = ?, category_id = ?, condition_type = ? WHERE id = ?";
                $stmt = $pdo->prepare($updateQuery);
                $stmt->execute([
                    $productData['title'],
                    $productData['description'],
                    $productData['price'],
                    $productData['location'],
                    $productData['item_type'],
                    $productData['image'],
                    $catId,
                    $productData['condition_type'],
                    $productId
                ]);
                $dbUpdated = true;
            } catch(PDOException $e) {
                // Fail gracefully to session fallback
            }
        }

        // Update sandbox session tracker
        if (isset($_SESSION['custom_products'])) {
            foreach ($_SESSION['custom_products'] as $key => $item) {
                if ($item['id'] == $productId) {
                    $_SESSION['custom_products'][$key] = array_merge(['id' => $productId], $productData);
                    break;
                }
            }
        }

        $successMessage = "✨ Pre-loved item details updated successfully!";
    } else {
        // CREATE MODE
        $newProduct = array_merge(['id' => time()], $productData);
        $dbSaved = false;
        if ($dbConnected) {
            try {
                $catStmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
                $catStmt->execute([$productData['category_name']]);
                $category = $catStmt->fetch(PDO::FETCH_ASSOC);
                $catId = $category ? $category['id'] : 1;

                $insertQuery = "INSERT INTO products (title, description, price, location, item_type, image, category_id, condition_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($insertQuery);
                $stmt->execute([
                    $productData['title'],
                    $productData['description'],
                    $productData['price'],
                    $productData['location'],
                    $productData['item_type'],
                    $productData['image'],
                    $catId,
                    $productData['condition_type']
                ]);
                $dbSaved = true;
            } catch(PDOException $e) {
                // Graceful fallback to session
            }
        }

        if (!isset($_SESSION['custom_products'])) {
            $_SESSION['custom_products'] = [];
        }
        $_SESSION['custom_products'][] = $newProduct;

        $successMessage = "✨ Pre-loved item listed successfully! " . ($dbSaved ? "Saved to local MySQL." : "Visible via Session Mock.");
    }
    $page = 'marketplace';
}

// Fetch products logic
if ($dbConnected) {
    try {
        $stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
        $dbProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($dbProducts) {
            $products = $dbProducts;
        }
    } catch(PDOException $e) {
        // Fallback handled below
    }
}

if (empty($products)) {
    $products = [
        [
            'id' => 101,
            'title' => 'Ergonomic Office Chair - Adjustable',
            'description' => 'Graduating next week and giving away my study chair for free. Must self-collect before Thursday morning!',
            'price' => 0.00,
            'location' => 'Sutera Residence Lobby',
            'item_type' => 'DONATE',
            'image' => 'https://images.unsplash.com/photo-1505843490538-5133c6c7d0e1?auto=format&fit=crop&w=500&q=80',
            'category_name' => 'Dorm Essentials',
            'condition_type' => 'Good (Minor normal wear)'
        ],
        [
            'id' => 102,
            'title' => 'Sony Noise-Canceling Wireless Headphones',
            'description' => 'Willing to swap with an iPad Pencil or a mechanical keyboard. Excellent battery life, pristine audio clarity.',
            'price' => 0.00,
            'location' => 'Engineering Library Level 3',
            'item_type' => 'EXCHANGE',
            'image' => 'https://images.unsplash.com/photo-1618366712010-f4ae9c647dcb?auto=format&fit=crop&w=500&q=80',
            'category_name' => 'Electronics',
            'condition_type' => 'Like New'
        ],
        [
            'id' => 103,
            'title' => 'Cozy Oversized Flannel Outerwear',
            'description' => 'Thrifted flannel, warm and cozy styling. Unisex size L, soft touch vintage fabric. Selling to clear space in my hostel.',
            'price' => 45.00,
            'location' => 'Student Activity Center (SAC)',
            'item_type' => 'SELL',
            'image' => 'https://images.unsplash.com/photo-1516257984-b1b4d707412e?auto=format&fit=crop&w=500&q=80',
            'category_name' => 'Clothing',
            'condition_type' => 'Good (Minor normal wear)'
        ]
    ];
}

// Handle Single Listing Fetch for Edit Form Populating
$editProduct = null;
$isEditMode = false;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editId = intval($_GET['id']);
    $isEditMode = true;
    
    // Find item to edit
    foreach ($products as $p) {
        if ($p['id'] == $editId) {
            $editProduct = $p;
            break;
        }
    }
}

// Leaderboard stats
$leaderboard = [
    ['name' => 'Masselindahwati', 'metric' => '24 Items Saved', 'avatar' => '🌸'],
    ['name' => 'Muhammad Azim', 'metric' => '18 Items Saved', 'avatar' => '🍀'],
    ['name' => 'Siti Aminah', 'metric' => '15 Items Saved', 'avatar' => '🌿'],
    ['name' => 'Albert Tan', 'metric' => '12 Items Saved', 'avatar' => '🍂']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UNIBAAZAR | Campus Thrift & Swap</title>
    <!-- Using Tailwind CSS for rapid styling matching the UI screenshots -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Injecting the requested color palette into Tailwind configuration
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        darkchoco: '#443025',
                        aloewood: '#7F5836',
                        milktea: '#AA7F66',
                        sakura: '#EC9C9D',
                        mistyrose: '#FDF1F0',
                    },
                    fontFamily: {
                        serif: ['Georgia', 'ui-serif', 'Cambria', 'Times New Roman', 'Times', 'serif'],
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #FDF1F0; color: #443025; }
        .hero-bg { background-color: #7F5836; background-image: linear-gradient(to right, #443025, #7F5836); }
    </style>
</head>
<body class="min-h-screen font-sans antialiased flex flex-col justify-between">

    <!-- Navigation Bar -->
</div>
    <nav class="bg-darkchoco text-mistyrose px-6 py-4 flex items-center justify-between shadow-md sticky top-0 z-50">
        <div class="flex items-center space-x-2">
            <div class="bg-sakura text-darkchoco font-bold rounded-full w-10 h-10 flex items-center justify-center text-xl">UB</div>
            <div>
                <a href="?page=home">
                    <h1 class="text-xl font-serif font-bold tracking-wider text-sakura cursor-pointer">UNIBAAZAR</h1>
                </a>
                <p class="text-[10px] uppercase tracking-widest text-milktea">Campus Thrift & Swap</p>
            </div>
        </div>
        <div class="hidden md:flex space-x-6 text-sm font-medium">
            <a href="?page=home" class="<?php echo $page == 'home' ? 'text-sakura border-b-2 border-sakura' : 'hover:text-sakura'; ?> transition flex items-center pb-1"><span class="mr-1"></span> Home</a>
            <a href="?page=marketplace" class="<?php echo $page == 'marketplace' ? 'text-sakura border-b-2 border-sakura' : 'hover:text-sakura'; ?> transition flex items-center pb-1"><span class="mr-1"></span> Marketplace</a>
            <a href="?page=sell" class="<?php echo $page == 'sell' ? 'text-sakura border-b-2 border-sakura' : 'hover:text-sakura'; ?> transition flex items-center pb-1"><span class="mr-1"></span> Sell Item</a>
            <a href="?page=cart" class="<?php echo $page == 'cart' ? 'text-sakura border-b-2 border-sakura' : 'hover:text-sakura'; ?> transition flex items-center pb-1">
                <span class="mr-1"🛒</span> Cart (<?php echo count($_SESSION['cart']); ?>)
            </a>
            <a href="seller_dashboard.php" class="text-green-300 hover:text-white transition flex items-center pb-1"><span class="mr-1"></span> Seller Center</a>
            <a href="admin_dashboard.php" class="text-blue-300 hover:text-white transition flex items-center pb-1"><span class="mr-1"></span> Admin</a>
        </div>
        <div class="flex items-center space-x-4">
            <?php if(isset($_SESSION['user_verified'])): ?>
                <div class="flex items-center space-x-2">
                    <span class="bg-green-500 w-2.5 h-2.5 rounded-full inline-block animate-pulse"></span>
                    <button class="bg-milktea text-darkchoco px-4 py-2 rounded-full text-sm font-semibold hover:bg-opacity-90 transition flex items-center">
                        <span class="mr-2">👤</span> <?php echo htmlspecialchars($_SESSION['student_name']); ?>
                    </button>
                    <a href="?action=logout" class="text-xs text-sakura hover:underline">Exit Gate</a>
                </div>
            <?php else: ?>
                <a href="?page=login" class="bg-sakura text-darkchoco px-5 py-2 rounded-full text-sm font-bold shadow-lg hover:bg-white transition flex items-center">
                    <span class="mr-2"></span> Login Gate
                </a>
            <?php endif; ?>
            <button class="bg-sakura text-darkchoco px-4 py-2 rounded-full text-sm font-bold shadow-lg hover:bg-white transition">
                MYR (RM)
            </button>
        </div>
    </nav>

    <!-- Database connectivity alerts -->
    <?php if(!$dbConnected): ?>
    <div class="bg-yellow-100 text-yellow-800 p-3 text-center text-sm border-b border-yellow-200">
        <strong>⚡ Sandbox Mode:</strong> Database offline. Login with <code>student.1465@unibaazar.edu.my</code> & <code>student123</code> or register a new sandbox user!
    </div>
    <?php endif; ?>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-6 py-8 flex-grow w-full">
        
        <?php if($successMessage): ?>
        <div id="alertBox" class="mb-6 bg-green-100 border border-green-300 text-green-800 px-5 py-4 rounded-xl shadow-md relative flex items-center justify-between" role="alert">
            <span class="font-semibold text-sm"><?php echo $successMessage; ?></span>
            <button onclick="document.getElementById('alertBox').remove()" class="text-green-800 font-bold ml-4">✕</button>
        </div>
        <?php endif; ?>

        <?php if($errorMessage): ?>
        <div id="errorAlertBox" class="mb-6 bg-red-100 border border-red-300 text-red-800 px-5 py-4 rounded-xl shadow-md relative flex items-center justify-between" role="alert">
            <span class="font-semibold text-sm"><?php echo $errorMessage; ?></span>
            <button onclick="document.getElementById('errorAlertBox').remove()" class="text-red-800 font-bold ml-4">✕</button>
        </div>
        <?php endif; ?>

        <?php if($page == 'home'): ?>
            <!-- HOME PAGE VIEW (Based on GUI Screenshot 2) -->
            <div class="bg-gradient-to-br from-aloewood to-darkchoco rounded-[2.5rem] p-10 md:p-16 text-mistyrose shadow-2xl relative overflow-hidden mb-8">
                <!-- Decorative pattern overlay -->
                <div class="absolute top-0 right-0 w-1/2 h-full opacity-10 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]"></div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-12 relative z-10 items-center">
                    <div>
                        <span class="bg-white/20 text-mistyrose text-xs font-bold px-4 py-1.5 rounded-full uppercase tracking-widest backdrop-blur-sm border border-white/30 inline-flex items-center mb-6">
                            <span class="mr-2"></span> Circular Economy in Action
                        </span>
                        <h2 class="text-5xl md:text-7xl font-serif font-bold mb-6 leading-[1.1] text-mistyrose">Give Pre-Loved Items <br><span class="text-sakura">a New Home.</span></h2>
                        <p class="text-milktea text-lg mb-10 leading-relaxed max-w-lg">
                            UNIBAAZAR connects university students around Malaysia to buy, sell, exchange, and donate pre-loved books, clothing, electronics, and dorm decor sustainably. Join a cozy marketplace built strictly for campus trade.
                        </p>
                        <div class="flex flex-wrap gap-4">
                            <a href="?page=marketplace" class="bg-sakura text-darkchoco px-8 py-4 rounded-full font-bold shadow-lg hover:bg-white transition flex items-center">
                                <span class="mr-2"></span> Browse Marketplace
                            </a>
                            <a href="?page=sell" class="bg-transparent border-2 border-mistyrose text-mistyrose px-8 py-4 rounded-full font-bold hover:bg-mistyrose hover:text-darkchoco transition flex items-center">
                                Start Selling Items
                            </a>
                        </div>
                    </div>
                    <div class="hidden md:block">
                        <div class="bg-[#3a271d]/80 backdrop-blur p-8 rounded-3xl border border-white/10 shadow-2xl transform hover:-translate-y-2 transition duration-500">
                            <div class="text-sakura text-6xl mb-6"></div>
                            <h3 class="text-2xl font-serif font-bold text-mistyrose mb-4">Zero Waste Campus Loop</h3>
                            <p class="text-milktea text-sm leading-relaxed">Instead of discarding items during relocation, list them here to help incoming juniors save money! Over 1,200 kg of potential landfill waste diverted this semester.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Row -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                <div class="bg-darkchoco p-6 rounded-2xl flex items-center justify-between text-mistyrose">
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-sakura font-bold mb-1">Campus Items Reused</p>
                        <p class="text-3xl font-serif font-bold">2,845</p>
                    </div>
                    <div class="bg-[#3a271d] p-3 rounded-full text-xl"></div>
                </div>
                <div class="bg-darkchoco p-6 rounded-2xl flex items-center justify-between text-mistyrose">
                    <div class="flex items-center justify-between border-t border-mistyrose pt-6">
                <span id="modalPrice" class="font-bold text-2xl text-darkchoco">RM 0.00</span>
                <button id="modalActionBtn" class="bg-sakura text-darkchoco font-bold px-6 py-3 rounded-xl shadow-lg hover:bg-[#e18e8f] transition">
                    🤝 Direct Campus Swap
                </button>
            </div>
                    <div class="bg-[#3a271d] p-3 rounded-full text-xl">🗑️</div>
                <div class="bg-darkchoco p-6 rounded-2xl flex items-center justify-between text-mistyrose">
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-sakura font-bold mb-1">Carbon Offsetting Rate</p>
                        <p class="text-3xl font-serif font-bold">84<span class="text-lg">%</span></p>
                    </div>
                    <div class="bg-[#3a271d] p-3 rounded-full text-xl">🌱</div>
                </div>
                <div class="bg-darkchoco p-6 rounded-2xl flex items-center justify-between text-mistyrose">
                    <div>
                        <p class="text-[10px] uppercase tracking-widest text-sakura font-bold mb-1">Active Student Sellers</p>
                        <p class="text-3xl font-serif font-bold">612</p>
                    </div>
                    <div class="bg-[#3a271d] p-3 rounded-full text-xl">👤</div>
                </div>
            </div>

        <?php elseif($page == 'login'): ?>
            <!-- LOGIN VIEW -->
            <div class="max-w-md mx-auto bg-white rounded-3xl p-8 md:p-10 shadow-xl border border-mistyrose my-12 animate-scale-up">
                <div class="text-center mb-8">
                    <div class="bg-mistyrose text-sakura border-2 border-sakura rounded-full w-14 h-14 flex items-center justify-center text-2xl mx-auto mb-4">
                        🔐
                    </div>
                    <h2 class="text-3xl font-serif font-bold text-darkchoco">Student Gate Login</h2>
                    <p class="text-xs text-aloewood mt-1">Access UMS circular marketplace & listing dashboards</p>
                </div>

                <form method="POST" action="?page=login">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="mb-5">
                        <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">University Email</label>
                        <input type="email" name="email" required placeholder="name@student.ums.edu.my" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                    </div>

                    <div class="mb-6">
                        <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Password</label>
                        <input type="password" name="password" required placeholder="••••••••" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                    </div>

                    <button type="submit" class="w-full bg-darkchoco text-mistyrose font-bold py-3.5 rounded-xl shadow-lg hover:bg-aloewood transition">
                        Verify & Login
                    </button>
                </form>

                <div class="text-center mt-6 pt-6 border-t border-mistyrose">
                    <p class="text-sm text-aloewood">New student on campus? <a href="?page=register" class="text-sakura font-bold hover:underline">Register Gate Account</a></p>
                </div>
            </div>

        <?php elseif($page == 'register'): ?>
            <!-- REGISTRATION VIEW -->
            <div class="max-w-md mx-auto bg-white rounded-3xl p-8 md:p-10 shadow-xl border border-mistyrose my-8 animate-scale-up">
                <div class="text-center mb-6">
                    <div class="bg-mistyrose text-sakura border-2 border-sakura rounded-full w-14 h-14 flex items-center justify-center text-2xl mx-auto mb-4">
                        📝
                    </div>
                    <h2 class="text-3xl font-serif font-bold text-darkchoco">Register Student ID</h2>
                    <p class="text-xs text-aloewood mt-1">Create your secure verified campus buyer/seller profile</p>
                </div>

                <form method="POST" action="?page=register">
                    <input type="hidden" name="action" value="register">

                    <div class="mb-4">
                        <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Full Name</label>
                        <input type="text" name="full_name" required placeholder="e.g. Masselindahwati" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-2.5 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                    </div>

                    <div class="mb-4">
                        <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">University Email</label>
                        <input type="email" name="email" required placeholder="username@student.ums.edu.my" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-2.5 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                    </div>

                    <div class="mb-4">
                        <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Phone Number</label>
                        <input type="text" name="phone" placeholder="e.g. 012-3456789" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-2.5 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Password</label>
                            <input type="password" name="password" required placeholder="••••••••" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-2.5 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Confirm</label>
                            <input type="password" name="confirm_password" required placeholder="••••••••" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-2.5 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-darkchoco text-mistyrose font-bold py-3.5 rounded-xl shadow-lg hover:bg-aloewood transition">
                        Register Account
                    </button>
                </form>

                <div class="text-center mt-6 pt-4 border-t border-mistyrose">
                    <p class="text-sm text-aloewood">Already have an account? <a href="?page=login" class="text-sakura font-bold hover:underline">Log in here</a></p>
                </div>
            </div>

        <?php elseif($page == 'sell'): ?>
            <!-- SELL ITEM VIEW (Based on GUI Screenshot 4) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 animate-fade-in">
                
                <!-- Main Form Area -->
                <div class="lg:col-span-2 bg-white rounded-3xl p-8 md:p-10 shadow-xl border border-mistyrose">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h2 class="text-3xl font-serif font-bold text-darkchoco">
                                <?php echo $isEditMode ? 'Edit Pre-Loved Item' : 'List a Pre-Loved Item'; ?>
                            </h2>
                            <p class="text-aloewood">
                                <?php echo $isEditMode ? 'Modify your current active campus listing details below.' : 'Easily turn your unwanted dorm belongings into pocket cash or support other juniors.'; ?>
                            </p>
                        </div>
                        <?php if($isEditMode): ?>
                            <a href="?page=sell" class="bg-gray-100 hover:bg-gray-200 text-darkchoco text-xs font-bold px-3 py-1.5 rounded-lg transition">
                                ✕ Cancel Edit
                            </a>
                        <?php endif; ?>
                        </div>

                    <?php if(!isset($_SESSION['user_verified'])): ?>
                    <div class="bg-red-50 text-darkchoco border border-sakura/50 rounded-2xl p-6 mb-8 flex flex-col md:flex-row items-center justify-between">
                        <div class="mb-4 md:mb-0">
                            <h4 class="font-bold text-base">⚠️ Campus Verification Required</h4>
                            <p class="text-xs text-aloewood mt-1">You must pass the University Student Gate check before publishing listings.</p>
                        </div>
                        <a href="?page=login" class="bg-sakura text-darkchoco font-bold px-6 py-2 rounded-xl text-sm shadow hover:bg-[#e18e8f] transition whitespace-nowrap">
                            Verify / Log In Now
                        </a>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="?page=sell" onsubmit="<?php echo isset($_SESSION['user_verified']) ? 'return true;' : "window.location.href='?page=login'; return false;"; ?>">
                        <input type="hidden" name="action" value="sell">
                        <?php if($isEditMode): ?>
                            <input type="hidden" name="product_id" value="<?php echo $editProduct['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="mb-6">
                            <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Item Title / Name</label>
                            <input type="text" name="title" required value="<?php echo $isEditMode ? htmlspecialchars($editProduct['title']) : ''; ?>" placeholder="e.g. Vintage Denim Jacket, Calculus Reference Book" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Listing Type / Mode</label>
                                <select name="item_type" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                                    <option value="SELL" <?php echo ($isEditMode && $editProduct['item_type'] == 'SELL') ? 'selected' : ''; ?>>For Sale (MYR - RM)</option>
                                    <option value="DONATE" <?php echo ($isEditMode && $editProduct['item_type'] == 'DONATE') ? 'selected' : ''; ?>>Donate (Free)</option>
                                    <option value="EXCHANGE" <?php echo ($isEditMode && $editProduct['item_type'] == 'EXCHANGE') ? 'selected' : ''; ?>>Exchange / Swap</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Price (RM)</label>
                                <input type="number" step="0.01" name="price" value="<?php echo $isEditMode ? htmlspecialchars($editProduct['price']) : ''; ?>" placeholder="e.g. 45" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Category</label>
                                <select name="category" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                                    <option <?php echo ($isEditMode && ($editProduct['category_name'] ?? '') == 'Books & Notes') ? 'selected' : ''; ?>>Books & Notes</option>
                                    <option <?php echo ($isEditMode && ($editProduct['category_name'] ?? '') == 'Electronics') ? 'selected' : ''; ?>>Electronics</option>
                                    <option <?php echo ($isEditMode && ($editProduct['category_name'] ?? '') == 'Clothing') ? 'selected' : ''; ?>>Clothing</option>
                                    <option <?php echo ($isEditMode && ($editProduct['category_name'] ?? '') == 'Dorm Essentials') ? 'selected' : ''; ?>>Dorm Essentials</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Item Condition</label>
                                <select name="condition" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition">
                                    <option <?php echo ($isEditMode && strpos(($editProduct['condition_type'] ?? ''), 'Like New') !== false) ? 'selected' : ''; ?>>Like New (No signs of wear)</option>
                                    <option <?php echo (!$isEditMode || strpos(($editProduct['condition_type'] ?? ''), 'Good') !== false) ? 'selected' : ''; ?>>Good (Minor normal wear)</option>
                                    <option <?php echo ($isEditMode && strpos(($editProduct['condition_type'] ?? ''), 'Fair') !== false) ? 'selected' : ''; ?>>Fair (Noticeable wear)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Listing Picture</label>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div onclick="document.getElementById('webUrlInput').focus()" class="border-2 border-dashed border-sakura bg-mistyrose/30 rounded-xl p-8 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-mistyrose transition">
                                    <span class="text-3xl mb-2">📷</span>
                                    <span class="font-bold text-darkchoco text-sm">Device Photo Link Mode</span>
                                    <span class="text-xs text-aloewood mt-1">Paste unsplash or web photo link on the right</span>
                                </div>
                                <div class="flex flex-col justify-center">
                                    <label class="text-xs text-darkchoco font-semibold mb-2">Paste Web Image URL</label>
                                    <input id="webUrlInput" name="image" type="url" value="<?php echo $isEditMode ? htmlspecialchars($editProduct['image']) : ''; ?>" placeholder="https://images.unsplash.com/photo-..." class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura transition">
                                </div>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Hostel/Campus Handover Location</label>
                            <input type="text" name="location" value="<?php echo $isEditMode ? htmlspecialchars($editProduct['location']) : (isset($_SESSION['campus_zone']) ? htmlspecialchars($_SESSION['campus_zone']) : 'Universiti Malaysia Sabah (UMS)'); ?>" class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura transition">
                        </div>

                        <div class="mb-8">
                            <label class="block text-xs font-bold text-darkchoco uppercase tracking-wider mb-2">Detailed Description & Swap Notes</label>
                            <textarea name="description" rows="4" required placeholder="e.g. Bought for RM120 brand new, only used a few times. Willing to exchange for a mechanical keyboard..." class="w-full bg-mistyrose/50 border border-mistyrose rounded-xl py-3 px-4 focus:outline-none focus:border-sakura focus:ring-2 focus:ring-sakura/20 transition resize-none"><?php echo $isEditMode ? htmlspecialchars($editProduct['description']) : ''; ?></textarea>
                        </div>

                        <button type="submit" class="w-full bg-sakura text-darkchoco font-bold text-lg py-4 rounded-xl shadow-lg hover:bg-[#e08b8c] hover:shadow-xl transition transform hover:-translate-y-1">
                            <?php echo $isEditMode ? 'UPDATE LISTING NOW' : 'PUBLISH ITEM NOW'; ?>
                        </button>
                    </form>
                </div>

                <!-- Analytics Sidebar Area -->
                <div class="lg:col-span-1 space-y-6">
                    <div class="bg-darkchoco rounded-3xl p-6 text-mistyrose shadow-xl">
                        <div class="flex items-center mb-4 border-b border-[#5a4233] pb-4">
                            <span class="text-sakura text-xl mr-3">📈</span>
                            <h3 class="font-serif font-bold text-xl text-sakura">My Listing Analytics</h3>
                        </div>
                        <p class="text-sm text-milktea mb-6">Monitor visitor clicks and wishlists on your hostel trade listings</p>
                        
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="bg-[#3a271d] rounded-xl p-3">
                                <p class="text-2xl font-bold text-mistyrose mb-1">114</p>
                                <p class="text-[8px] uppercase tracking-wider text-sakura">Impressions</p>
                            </div>
                            <div class="bg-[#3a271d] rounded-xl p-3">
                                <p class="text-2xl font-bold text-mistyrose mb-1">16</p>
                                <p class="text-[8px] uppercase tracking-wider text-sakura">Wishlists</p>
                            </div>
                            <div class="bg-[#3a271d] rounded-xl p-3 border border-sakura/30">
                                <p class="text-2xl font-bold text-sakura mb-1"><?php echo isset($_SESSION['custom_products']) ? count($_SESSION['custom_products']) : 0; ?></p>
                                <p class="text-[8px] uppercase tracking-wider text-sakura">Active Items</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-mistyrose rounded-3xl p-6 shadow-md">
                        <div class="flex items-center mb-4">
                            <span class="text-darkchoco text-xl mr-3"></span>
                            <h3 class="font-serif font-bold text-lg text-darkchoco">Manage My Listings (CRUD)</h3>
                        </div>
                        <div class="space-y-3 max-h-[400px] overflow-y-auto">
                            <?php if(!empty($products)): ?>
                                <?php foreach($products as $item): ?>
                                <div class="bg-mistyrose p-3 rounded-xl border border-sakura/20 flex items-center justify-between">
                                    <div class="truncate max-w-[65%]">
                                        <h5 class="text-xs font-bold text-darkchoco truncate"><?php echo htmlspecialchars($item['title']); ?></h5>
                                        <p class="text-[10px] text-milktea uppercase tracking-wider font-semibold"><?php echo htmlspecialchars($item['item_type']); ?></p>
                                    </div>
                                    <div class="flex space-x-1">
                                        <!-- Edit button -->
                                        <a href="?page=sell&action=edit&id=<?php echo $item['id']; ?>" class="bg-white hover:bg-sakura hover:text-darkchoco text-darkchoco p-2 rounded-lg text-xs transition" title="Edit Listing">
                                            EDIT
                                        </a>
                                        <!-- Delete/Discard button -->
                                        <a href="?page=sell&action=delete&id=<?php echo $item['id']; ?>" onclick="return confirm('⚠️ Are you sure you want to discard this pre-loved item listing?');" class="bg-white hover:bg-red-500 hover:text-white text-darkchoco p-2 rounded-lg text-xs transition" title="Delete/Discard Listing">
                                            DELETE
                                        </a>
                                    </div>
                                </div>
                                <?php endforeach; ?>

                            <?php else: ?>
                            
                                <div class="bg-white/60 p-4 rounded-xl border border-dashed border-milktea">
                                    <p class="text-sm text-aloewood leading-relaxed">
                                        💡 You don't have any active items listed. Fill the form to start trading!
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif($page == 'cart'): ?>
            <div class="max-w-4xl mx-auto bg-white rounded-3xl p-8 md:p-10 shadow-xl border border-mistyrose my-8">
                <h2 class="text-3xl font-serif font-bold text-darkchoco mb-6 flex items-center">
                    <span class="mr-3"></span> Your Shopping Cart
                </h2>

                <?php if (empty($_SESSION['cart'])): ?>
                    <div class="text-center py-12 bg-mistyrose/30 rounded-2xl border border-dashed border-sakura">
                        <span class="text-4xl"></span>
                        <h3 class="text-xl font-bold text-darkchoco mt-4">Your cart is empty!</h3>
                        <p class="text-aloewood mt-2 mb-6">Looks like you haven't added any pre-loved items yet.</p>
                        <a href="Index.php" class="bg-sakura text-darkchoco font-bold px-6 py-3 rounded-xl hover:bg-[#e18e8f] transition inline-block">Browse Marketplace</a>
                    </div>
                <?php else: ?>
                    <div class="space-y-4 mb-8">
                        <?php 
                        $grand_total = 0;
                        foreach ($_SESSION['cart'] as $index => $item): 
                            $grand_total += $item['price'];
                        ?>
                            <div class="flex items-center justify-between p-4 border border-mistyrose rounded-2xl hover:shadow-md transition">
                                <div class="flex items-center space-x-4">
                                    <img src="<?= $item['image'] ? $item['image'] : 'https://images.unsplash.com/photo-1540518614846-7eded433c457?auto=format&fit=crop&w=500&q=80' ?>" class="w-16 h-16 object-cover rounded-xl border border-mistyrose">
                                    <div>
                                        <h4 class="font-bold text-darkchoco"><?= htmlspecialchars($item['title']) ?></h4>
                                        <p class="text-sm text-emerald-600 font-bold">RM <?= number_format($item['price'], 2) ?></p>
                                    </div>
                                </div>
                                <a href="Index.php?action=remove_item&index=<?= $index ?>" class="text-red-500 hover:bg-red-50 p-2 rounded-lg transition" title="Remove Item">✕ Remove</a>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php $_SESSION['cart_total'] = $grand_total; ?>

                    <div class="bg-mistyrose/50 p-6 rounded-2xl flex flex-col md:flex-row justify-between items-center mt-8 border-t border-gray-100">
                        <div class="mb-4 md:mb-0">
                            <p class="text-sm text-aloewood font-bold uppercase tracking-wider">Subtotal Due</p>
                            <p class="text-3xl font-black text-darkchoco">RM <?= number_format($grand_total, 2) ?></p>
                        </div>
                        <a href="payment_process.php" class="w-full md:w-auto bg-emerald-600 text-white font-bold px-8 py-4 rounded-xl shadow-md hover:bg-emerald-700 transition text-center">
                        Proceed to Gateway Checkout
                        </a>
                    </div>
                <?php endif; ?>
            </div>

        <?php elseif($page == 'sustainability'): ?>
            <!-- SUSTAINABILITY GREEN REPORT PAGE -->
            <div class="bg-white rounded-3xl p-8 md:p-12 shadow-xl border border-mistyrose max-w-5xl mx-auto">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <span class="text-sakura text-5xl mb-4 inline-block">🌱</span>
                    <h2 class="text-4xl font-serif font-bold text-darkchoco mb-3">Green Campus Initiative</h2>
                    <p class="text-aloewood">UNIBAAZAR actively fosters a circular economy across Malaysian universities, reducing greenhouse gas emissions and protecting campus environments.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
                    <div class="bg-mistyrose p-6 rounded-2xl border border-sakura/20 text-center">
                        <p class="text-4xl font-serif font-bold text-darkchoco mb-1">1,240 kg</p>
                        <h4 class="font-bold text-xs uppercase tracking-wider text-aloewood">Landfill Waste Saved</h4>
                    </div>
                    <div class="bg-mistyrose p-6 rounded-2xl border border-sakura/20 text-center">
                        <p class="text-4xl font-serif font-bold text-darkchoco mb-1">3.2 Tons</p>
                        <h4 class="font-bold text-xs uppercase tracking-wider text-aloewood">CO2 Equivalent Prevented</h4>
                    </div>
                    <div class="bg-mistyrose p-6 rounded-2xl border border-sakura/20 text-center">
                        <p class="text-4xl font-serif font-bold text-darkchoco mb-1">RM 14,350</p>
                        <h4 class="font-bold text-xs uppercase tracking-wider text-aloewood">Total Student Savings</h4>
                    </div>
                </div>

                <!-- Green Leaderboard matching schema.sql Table definitions -->
                <div class="bg-darkchoco p-8 rounded-2xl text-mistyrose shadow-lg mb-8">
                    <h3 class="text-2xl font-serif font-bold text-sakura mb-4 flex items-center">
                        <span class="mr-3">🏆</span> Eco-Leaderboard (Items Saved)
                    </h3>
                    <p class="text-sm text-milktea mb-6">Recognizing students with outstanding participation in the Campus Swap & Donation drives.</p>
                    <div class="space-y-4">
                        <?php foreach($leaderboard as $index => $row): ?>
                        <div class="bg-[#3a271d] p-4 rounded-xl flex items-center justify-between border-l-4 border-sakura">
                            <div class="flex items-center space-x-3">
                                <span class="text-xl"><?php echo $row['avatar']; ?></span>
                                <div>
                                    <h5 class="font-bold text-sm text-mistyrose"><?php echo $row['name']; ?></h5>
                                    <p class="text-[10px] text-milktea">Top Contributor</p>
                                </div>
                            </div>
                            <span class="text-sakura text-sm font-bold"><?php echo $row['metric']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        <?php elseif($page == 'about'): ?>
            <!-- ABOUT US / COMPLIANCE PAGE -->
            <div class="bg-white rounded-3xl p-8 md:p-12 shadow-xl border border-mistyrose max-w-4xl mx-auto">
                <h2 class="text-4xl font-serif font-bold text-darkchoco mb-4 text-center">Our Academic Mission</h2>
                <p class="text-center text-aloewood max-w-2xl mx-auto mb-12">Designed as a practical solution bridging Database Design with responsive graphical interface design for Universiti Malaysia Sabah.</p>

                <div class="prose prose-brown mx-auto text-aloewood space-y-6">
                    <p>
                        <strong>UNIBAAZAR</strong> is built on the <strong>Model-View-Controller (MVC) architecture</strong>, separating transactional campus databases from premium CSS interfaces. By isolating system dependencies, we facilitate ultra-secure student trade circles.
                    </p>
                    <div class="border-l-4 border-sakura pl-6 py-2 my-8 bg-mistyrose/50 rounded-r-xl">
                        <h4 class="font-serif font-bold text-lg text-darkchoco mb-1">Campus Safety Code</h4>
                        <ul class="list-disc list-inside text-sm space-y-1">
                            <li><strong>Physical Safety First:</strong> Always coordinate safe swaps at daylight zones (Lobbies/Libraries).</li>
                            <li><strong>Honest Condition Tags:</strong> Be clear regarding item condition.</li>
                            <li><strong>Sustainable Values:</strong> Prefer fair swaps over excessive commercial pricing.</li>
                        </ul>
                    </div>
                    <p>
                        For inquiry, security checks, or technical feedback, student representatives can submit a campus-directed ticket to the system engineering coordinators.
                    </p>
                </div>
            </div>

        <?php else: ?>

            <!-- Search and Filter Bar -->
            <div class="mb-8 flex justify-between items-end">
                <div>
                    <h2 class="text-4xl font-serif font-bold text-darkchoco mb-2">Campus Marketplace</h2>
                    <p class="text-aloewood">Find pre-loved items from university student peers in Malaysian Ringgit (RM).</p>
                </div>
                <button onclick="window.location.reload();" class="text-sm text-milktea hover:text-darkchoco underline">Reset Search Filters</button>
            </div>

            <div class="bg-darkchoco p-6 rounded-2xl shadow-xl mb-12">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-4 relative">
                        <span class="absolute left-4 top-3 text-milktea"></span>
                        <input id="marketSearch" onkeyup="filterMarketplace()" type="text" placeholder="Search textbook name, oversized clothing, chairs..." class="w-full bg-[#3a271d] text-mistyrose rounded-xl py-3 pl-10 pr-4 border border-aloewood focus:outline-none focus:border-sakura placeholder-milktea">
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] text-sakura uppercase tracking-wider font-bold mb-1 block">Category</label>
                        <select id="marketCategory" onchange="filterMarketplace()" class="w-full bg-[#3a271d] text-mistyrose rounded-xl py-2 px-3 border border-aloewood focus:outline-none text-sm">
                            <option value="">All Categories</option>
                            <option value="Books & Notes">Books & Notes</option>
                            <option value="Electronics">Electronics</option>
                            <option value="Clothing">Clothing</option>
                            <option value="Dorm Essentials">Dorm Essentials</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] text-sakura uppercase tracking-wider font-bold mb-1 block">Condition</label>
                        <select id="marketCondition" onchange="filterMarketplace()" class="w-full bg-[#3a271d] text-mistyrose rounded-xl py-2 px-3 border border-aloewood focus:outline-none text-sm">
                            <option value="">Any Condition</option>
                            <option value="Like New">Like New</option>
                            <option value="Good">Good</option>
                            <option value="Fair">Fair</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] text-sakura uppercase tracking-wider font-bold mb-1 block">Transaction Type</label>
                        <select id="marketType" onchange="filterMarketplace()" class="w-full bg-[#3a271d] text-mistyrose rounded-xl py-2 px-3 border border-aloewood focus:outline-none text-sm">
                            <option value="">Any Type</option>
                            <option value="SELL">Sell</option>
                            <option value="DONATE">Donate</option>
                            <option value="EXCHANGE">Exchange</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-[10px] text-sakura uppercase tracking-wider font-bold mb-1 flex justify-between"><span>Max Price</span> <span id="priceLabel">RM 300</span></label>
                        <input id="marketPrice" oninput="updatePriceLabel(this.value); filterMarketplace();" type="range" class="w-full accent-sakura" min="0" max="1000" value="300">
                    </div>
                </div>
            </div>

            <!-- Product Grid -->
            <div id="productGrid" class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <?php foreach($products as $product): ?>
                    
                    <?php 
                        // Determine badge color based on transaction type
                        $badgeColor = 'bg-sakura text-darkchoco';
                        if($product['item_type'] == 'EXCHANGE') $badgeColor = 'bg-purple-300 text-purple-900';
                        if($product['item_type'] == 'DONATE') $badgeColor = 'bg-green-300 text-green-900';
                    ?>

                    <div class="product-card bg-white rounded-3xl overflow-hidden shadow-lg border-2 border-transparent hover:border-sakura transition duration-300 group cursor-pointer"
                         data-title="<?php echo strtolower(htmlspecialchars($product['title'])); ?>"
                         data-category="<?php echo htmlspecialchars($product['category_name'] ?? ''); ?>"
                         data-condition="<?php echo htmlspecialchars($product['condition_type'] ?? ''); ?>"
                         data-type="<?php echo htmlspecialchars($product['item_type']); ?>"
                         data-price="<?php echo floatval($product['price']); ?>">
                        
                        <!-- Image Area -->
                        <div class="relative h-64 bg-mistyrose flex items-center justify-center p-6">
                            <span class="absolute top-4 left-4 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider <?php echo $badgeColor; ?>">
                                <?php echo htmlspecialchars($product['item_type']); ?>
                            </span>
                            <button class="absolute top-4 right-4 text-sakura bg-white p-2 rounded-full shadow hover:text-red-500 hover:scale-110 transition">
                                ♡
                            </button>
                            <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="Product" class="h-full object-contain mix-blend-multiply group-hover:scale-105 transition duration-500">
                        </div>
                        
                        <!-- Content Area -->
                        <div class="p-6">
                            <div class="text-xs text-aloewood mb-2 flex items-center">
                                <span class="mr-1">📍</span> <?php echo htmlspecialchars($product['location']); ?>
                            </div>
                            <h3 class="font-serif font-bold text-xl text-darkchoco mb-2 leading-tight truncate">
                                <?php echo htmlspecialchars($product['title']); ?>
                            </h3>
                            <p class="text-sm text-milktea line-clamp-2 mb-4 h-10">
                                <?php echo htmlspecialchars($product['description']); ?>
                            </p>
                            
                            <div class="flex items-center justify-between pt-4 border-t border-mistyrose">
                                <?php if($product['item_type'] == 'SELL'): ?>
                                    <span class="font-bold text-xl text-darkchoco">RM <?php echo number_format($product['price'], 2); ?></span>
                                <?php elseif($product['item_type'] == 'DONATE'): ?>
                                    <span class="font-bold text-xl text-green-600">FREE</span>
                                <?php else: ?>
                                    <span class="font-bold text-lg text-purple-600">TRADE</span>
                                <?php endif; ?>
                                <button onclick="openProductModal('<?php echo $product['id']; ?>', '<?php echo addslashes($product['title']); ?>', '<?php echo addslashes($product['description']); ?>', '<?php echo $product['price']; ?>', '<?php echo $product['image']; ?>')" class="bg-darkchoco text-mistyrose px-4 py-2 rounded-xl text-sm font-medium hover:bg-aloewood transition">
    View Details
</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Zero State Search Message -->
            <div id="noResults" class="hidden text-center py-16">
                <span class="text-4xl">🔍</span>
                <h3 class="font-serif font-bold text-xl text-darkchoco mt-4">No pre-loved items match your filters</h3>
                <p class="text-aloewood text-sm mt-1">Try modifying your text search or increasing your price scope.</p>
            </div>

        <?php endif; ?>

    </main>

    <!-- Detailed Product View Modal -->
   <div id="detailModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 relative shadow-2xl">
        <button onclick="closeProductModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-700 text-xl font-bold">✕</button>
        
        <h3 id="modalTitle" class="font-bold text-xl text-gray-900 mb-2">Item Title</h3>
        <p id="modalDescription" class="text-sm text-gray-600 mb-6">Description content.</p>
        
        <form method="POST" action="Index.php">
            <input type="hidden" name="action" value="add_to_cart">
            <input type="hidden" name="product_id" id="modalIdField">
            <input type="hidden" name="product_title" id="modalTitleField">
            <input type="hidden" name="product_price" id="modalPriceField">
            <input type="hidden" name="product_image" id="modalImageField">
            
            <div class="flex items-center justify-between border-t pt-4">
                <span id="modalPrice" class="font-black text-xl text-gray-800">RM 0.00</span>
                <button type="submit" class="bg-emerald-600 text-white font-bold px-6 py-2.5 rounded-xl hover:bg-emerald-700 transition shadow-sm">
                    🛒 Add to Cart
                </button>
            </div>
        </form>
    </div>
</div>

    <!-- Footer -->
    <footer class="bg-darkchoco text-mistyrose py-12 border-t-8 border-sakura mt-auto">
        <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <h1 class="text-2xl font-serif font-bold text-sakura mb-4">UNIBAAZAR</h1>
                <p class="text-sm text-milktea">Where students buy smart, sell easy, and live sustainably. Connecting verified college peers across Malaysia.</p>
            </div>
            <div>
                <h4 class="font-bold text-sakura mb-4 uppercase tracking-wider text-sm">Quick Links</h4>
                <ul class="space-y-2 text-sm text-milktea">
                    <li><a href="?page=home" class="hover:text-sakura">Home</a></li>
                    <li><a href="?page=marketplace" class="hover:text-sakura">Live Marketplace</a></li>
                    <li><a href="?page=sell" class="hover:text-sakura">Sell Pre-Loved Item</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold text-sakura mb-4 uppercase tracking-wider text-sm">Trust & Compliance</h4>
                <ul class="space-y-2 text-sm text-milktea">
                    <li><a href="?page=about" class="hover:text-sakura">Campus Safety Guidelines</a></li>
                    <li><a href="?page=about" class="hover:text-sakura">Community Guidelines</a></li>
                    <li><a href="?page=about" class="hover:text-sakura">Privacy Policy</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold text-sakura mb-4 uppercase tracking-wider text-sm">Campus Coverage</h4>
                <p class="text-sm text-milktea mb-4">Universiti Malaysia Sabah (UMS), Universiti Malaya (UM), UKM Bangi, USM Penang...</p>
                <p class="text-xs text-aloewood">&copy; 2026 UNIBAAZAR Inc. Group 6.</p>
            </div>
        </div>
    </footer>

    <!-- Frontend Interactive Scripts -->
    <script>
    
function openProductModal(id, title, desc, price, image) {
    // Fill text visuals
    document.getElementById('modalTitle').innerText = title;
    document.getElementById('modalDescription').innerText = desc;
    document.getElementById('modalPrice').innerText = "RM " + parseFloat(price).toFixed(2);
    
    // Fill hidden form inputs
    document.getElementById('modalIdField').value = id;
    document.getElementById('modalTitleField').value = title;
    document.getElementById('modalPriceField').value = price;
    document.getElementById('modalImageField').value = image;
    
    // Toggle displays
    document.getElementById('detailModal').classList.remove('hidden');
    document.getElementById('detailModal').classList.add('flex');
}

function closeProductModal() {
    document.getElementById('detailModal').classList.add('hidden');
    document.getElementById('detailModal').classList.remove('flex');
}

    </script>
</body>
</html>