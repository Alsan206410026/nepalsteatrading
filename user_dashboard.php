

<?php
require 'connection.php';
session_start();
require_once 'auth_status_guard.php';
enforceActiveSession($conn);
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'user') {
    header("Location: admin_dashboard.php");
    exit;
}

$full_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
$user_id = (int)$_SESSION['user_id'];

function makeFakeId($prefix, $real_id) {
    $number = ((int)$real_id * 63) + 6;
    return $prefix . str_pad((string)$number, 4, '0', STR_PAD_LEFT);
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$user_result = mysqli_query($conn, "SELECT email, phone, address FROM users WHERE id = {$user_id}");
$user = $user_result ? mysqli_fetch_assoc($user_result) : null;

$product_count_result = mysqli_query($conn, "SELECT COUNT(*) AS total_products FROM products");
$total_products = (int)mysqli_fetch_assoc($product_count_result)['total_products'];

$orders_count_result = mysqli_query($conn, "SELECT COUNT(*) AS total_orders FROM orders WHERE user_id = {$user_id} AND deleted_by_user = 0");
$orders_count = $orders_count_result ? mysqli_fetch_assoc($orders_count_result) : ['total_orders' => 0];

$orders_spent_result = mysqli_query($conn, "
    SELECT COALESCE(SUM(total_price), 0) AS total_spent
    FROM orders
    WHERE user_id = {$user_id}
    AND deleted_by_user = 0
        AND deleted_by_admin = 0
        AND is_delivered = 1
    AND (cancel_reason IS NULL OR TRIM(cancel_reason) = '')
");
$orders_spent = $orders_spent_result ? mysqli_fetch_assoc($orders_spent_result) : ['total_spent' => 0];

$total_orders = (int)$orders_count['total_orders'];
$total_spent = (float)$orders_spent['total_spent'];
$cart_count = array_sum($_SESSION['cart']);

$recent_orders = mysqli_query($conn, "
    SELECT o.id, p.product_name, o.quantity, o.total_price, o.created_at
    FROM orders o
    INNER JOIN products p ON p.id = o.product_id
    WHERE o.user_id = {$user_id} AND o.deleted_by_user = 0
    ORDER BY o.id DESC
    LIMIT 5
");
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
     <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <div id="profileBackdrop" class="hidden fixed inset-0 bg-black/20 z-[45]"></div>
    <div id="profilePanel" class="hidden fixed right-3 top-20 md:right-6 md:top-24 w-[calc(100%-1.5rem)] max-w-sm bg-white border border-gray-300 rounded-md shadow-xl z-[55]">
        <div class="flex items-center justify-between p-3 border-b border-gray-200">
            <h2 class="text-lg font-semibold">My Profile</h2>
            <button id="closeProfilePanel" type="button" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1 rounded-md">Close</button>
        </div>
        <div class="p-4 space-y-3">
            <p class="text-sm text-gray-600"><span class="font-semibold text-gray-800">Name:</span> <?php echo htmlspecialchars($full_name); ?></p>
            <p class="text-sm text-gray-600"><span class="font-semibold text-gray-800">Email:</span> <?php echo htmlspecialchars($user['email'] ?? '-'); ?></p>
            <p class="text-sm text-gray-600"><span class="font-semibold text-gray-800">Phone:</span> <?php echo htmlspecialchars($user['phone'] ?? '-'); ?></p>
            <p class="text-sm text-gray-600"><span class="font-semibold text-gray-800">Address:</span> <?php echo htmlspecialchars($user['address'] ?? '-'); ?></p>
        </div>
    </div>

    <div id="mobileOverlay" class="hidden fixed inset-0 bg-black/40 z-40 lg:hidden"></div>
    <div id="sideNav" class="fixed top-0 left-0 h-screen w-72 bg-blue-900 p-4 overflow-y-auto z-50 transform -translate-x-full transition-transform duration-300 lg:translate-x-0">
        <?php include 'frontend/navbar_user.php'; ?>
        <div class="mt-4 pt-3 border-t border-blue-700 lg:hidden">
            <button id="closeSidebar" type="button" class="w-full bg-white text-blue-900 font-semibold text-center px-3 py-1 rounded-md">Close</button>
        </div>
        <div class="mt-2 pt-3 border-t border-blue-700 lg:hidden">
            <button id="mobileSettingsBtn" type="button" class="w-full bg-white text-blue-900 font-semibold text-center px-3 py-2 rounded-md">⚙ Settings</button>
        </div>
    </div>
    
    <div class="lg:hidden p-4 pb-0">
        <button id="menuToggle" type="button" class="inline-flex items-center gap-2 bg-blue-900 text-white px-4 py-2 rounded-md shadow">
            <span class="text-lg leading-none">&#9776;</span>
            <span>Menu</span>
        </button>
    </div>
    
    <div class="lg:ml-72 w-full lg:w-[calc(100%-18rem)] p-4 md:p-6 flex flex-col">
        <div>
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold">User Dashboard</h1>
                    <p class="text-gray-700 mt-1">Welcome, <?php echo htmlspecialchars($full_name); ?>. Track your shopping activity and manage your account here.</p>
                </div>
                <button id="topSettingsBtn" type="button" class="hidden lg:inline-flex shrink-0 items-center gap-2 bg-white border border-gray-300 text-gray-800 px-3 py-2 rounded-md shadow-sm hover:bg-gray-50">
                    <span class="text-lg leading-none">⚙</span>
                    <span class="font-semibold">Settings</span>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mt-6">
                <div class="bg-white rounded-md border border-gray-300 p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Available Products</p>
                    <p class="text-2xl font-bold mt-1"><?php echo $total_products; ?></p>
                </div>
                <div class="bg-white rounded-md border border-gray-300 p-4 shadow-sm">
                    <p class="text-sm text-gray-500">My Orders</p>
                    <p class="text-2xl font-bold mt-1"><?php echo $total_orders; ?></p>
                </div>
                <div class="bg-white rounded-md border border-gray-300 p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Cart Items</p>
                    <p class="text-2xl font-bold mt-1"><?php echo $cart_count; ?></p>
                </div>
                <div class="bg-white rounded-md border border-gray-300 p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Total Spent</p>
                    <p class="text-2xl font-bold mt-1">Rs.<?php echo number_format($total_spent, 2); ?></p>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mt-6">
                <div class="xl:col-span-2 bg-white border border-gray-300 rounded-md shadow-sm p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-xl font-semibold">Recent Orders</h2>
                        <a href="view_orders.php" class="text-blue-600 hover:underline">View all</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full border border-gray-200">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="text-left p-2 border border-gray-200">Order ID</th>
                                    <th class="text-left p-2 border border-gray-200">Product</th>
                                    <th class="text-left p-2 border border-gray-200">Qty</th>
                                    <th class="text-left p-2 border border-gray-200">Total</th>
                                    <th class="text-left p-2 border border-gray-200">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recent_orders && mysqli_num_rows($recent_orders) > 0) { ?>
                                    <?php while ($order = mysqli_fetch_assoc($recent_orders)) { ?>
                                        <?php $display_order_code = makeFakeId('OD', (int)$order['id']); ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="p-2 border border-gray-200"><?php echo htmlspecialchars($display_order_code); ?></td>
                                            <td class="p-2 border border-gray-200"><?php echo htmlspecialchars($order['product_name']); ?></td>
                                            <td class="p-2 border border-gray-200"><?php echo $order['quantity']; ?></td>
                                            <td class="p-2 border border-gray-200">Rs.<?php echo number_format($order['total_price'], 2); ?></td>
                                            <td class="p-2 border border-gray-200"><?php echo date('Y-m-d', strtotime($order['created_at'])); ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="5" class="p-3 text-center text-gray-500 border border-gray-200">No orders yet.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="bg-white border border-gray-300 rounded-md shadow-sm p-4">
                        <h2 class="text-xl font-semibold mb-3">Quick Actions</h2>
                        <div class="flex flex-col gap-2">
                            <a href="index.php" class="bg-amber-600 text-white text-center px-3 py-2 rounded-md hover:bg-amber-700">Go to Home Page</a>
                            <a href="view_products.php" class="bg-blue-600 text-white text-center px-3 py-2 rounded-md hover:bg-blue-700">Browse Products</a>
                            <a href="cart.php" class="bg-indigo-600 text-white text-center px-3 py-2 rounded-md hover:bg-indigo-700">Open Cart</a>
                            <a href="view_orders.php" class="bg-emerald-600 text-white text-center px-3 py-2 rounded-md hover:bg-emerald-700">My Orders</a>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-300 rounded-md shadow-sm p-4">
                        <div class="bg-white rounded-lg shadow-md p-5 border border-gray-200">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Tea Brewing Guide</h3>
                                <div class="text-2xl">☕</div>
                            </div>
                            
                            <div class="space-y-3">
                                <div class="bg-cyan-50 rounded-lg p-3 border border-cyan-200">
                                    <p class="text-xs font-semibold text-cyan-900 uppercase tracking-wide mb-1">Water Temperature</p>
                                    <div class="text-sm text-cyan-900 font-bold leading-6">
                                        <p>Green Tea: 70-80°C</p>
                                        <p>White Tea: 70-80°C</p>
                                        <p>Oolong Tea: 85-90°C</p>
                                        <p>Black Tea: 95-100°C</p>
                                        <p>Herbal Tea: 95-100°C</p>
                                    </div>
                                </div>
                                
                                <div class="bg-amber-50 rounded-lg p-3 border border-amber-200">
                                    <p class="text-xs font-semibold text-amber-900 uppercase tracking-wide mb-1">Brewing Time</p>
                                    <p class="text-sm text-amber-900 font-bold">3-5 Minutes</p>
                                    <p class="text-xs text-amber-800 mt-1">Keep tea in hot water longer for stronger flavor</p>
                                </div>
                                
                                <div class="bg-green-50 rounded-lg p-3 border border-green-200">
                                    <p class="text-xs font-semibold text-green-900 uppercase tracking-wide mb-1">Storage Tip</p>
                                    <p class="text-sm text-green-900 font-bold">Airtight Container</p>
                                    <p class="text-xs text-green-800 mt-1">Keep away from light and moisture</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<script>
(function () {
    const menuToggle = document.getElementById('menuToggle');
    const sideNav = document.getElementById('sideNav');
    const mobileOverlay = document.getElementById('mobileOverlay');
    const closeSidebar = document.getElementById('closeSidebar');
    const navLinks = sideNav ? sideNav.querySelectorAll('a') : [];
    const topSettingsBtn = document.getElementById('topSettingsBtn');
    const mobileSettingsBtn = document.getElementById('mobileSettingsBtn');
    const profilePanel = document.getElementById('profilePanel');
    const profileBackdrop = document.getElementById('profileBackdrop');
    const closeProfilePanel = document.getElementById('closeProfilePanel');

    const openMenu = () => {
        sideNav.classList.remove('-translate-x-full');
        mobileOverlay.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    const closeMenu = () => {
        sideNav.classList.add('-translate-x-full');
        mobileOverlay.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const openProfile = () => {
        if (!profilePanel || !profileBackdrop) return;
        profilePanel.classList.remove('hidden');
        profileBackdrop.classList.remove('hidden');
    };

    const closeProfile = () => {
        if (!profilePanel || !profileBackdrop) return;
        profilePanel.classList.add('hidden');
        profileBackdrop.classList.add('hidden');
    };

    const toggleProfile = () => {
        if (!profilePanel) return;
        if (profilePanel.classList.contains('hidden')) {
            openProfile();
        } else {
            closeProfile();
        }
    };

    menuToggle?.addEventListener('click', openMenu);
    closeSidebar?.addEventListener('click', closeMenu);
    mobileOverlay?.addEventListener('click', closeMenu);
    profileBackdrop?.addEventListener('click', closeProfile);
    closeProfilePanel?.addEventListener('click', closeProfile);
    topSettingsBtn?.addEventListener('click', toggleProfile);
    mobileSettingsBtn?.addEventListener('click', toggleProfile);

    navLinks.forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 1024) {
                closeMenu();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeProfile();
        }
    });
})();
</script>
</body>
</html>
<?php mysqli_close($conn); ?>


