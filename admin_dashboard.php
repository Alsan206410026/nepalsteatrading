<?php
require 'connection.php';
session_start();
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: user_dashboard.php");
    exit;
}

$message = '';
$messagetype = 'error';

$admin_name = (isset($_SESSION['first_name']) ? $_SESSION['first_name'] : 'Admin') . ' ' . (isset($_SESSION['last_name']) ? $_SESSION['last_name'] : '');

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$users_count_result = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users");
$products_count_result = mysqli_query($conn, "SELECT COUNT(*) AS c FROM products");
$orders_count_result = mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders");
$revenue_result = mysqli_query($conn, "SELECT COALESCE(SUM(total_price), 0) AS total FROM orders");

$total_users = (int)mysqli_fetch_assoc($users_count_result)['c'];
$total_products = (int)mysqli_fetch_assoc($products_count_result)['c'];
$total_orders = (int)mysqli_fetch_assoc($orders_count_result)['c'];
$total_revenue = (float)mysqli_fetch_assoc($revenue_result)['total'];

$recent_users_result = mysqli_query($conn, "
    SELECT id, CONCAT(first_name, ' ', last_name) AS full_name, email, role, status
    FROM users
    ORDER BY id DESC
    LIMIT 5
");

$orders_result = mysqli_query($conn, "
    SELECT 
        o.id AS order_id,
        p.product_name,
        p.image,
        o.unit_price,
        o.quantity,
        o.total_price,
        u.id AS user_id,
        CONCAT(u.first_name, ' ', u.last_name) AS person_name,
        u.email,
        u.phone
    FROM orders o
    INNER JOIN products p ON p.id = o.product_id
    INNER JOIN users u ON u.id = o.user_id
    ORDER BY o.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Page</title>
     <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="lg:hidden p-4 pb-0">
        <button id="menuToggle" type="button" class="inline-flex items-center gap-2 bg-blue-900 text-white px-4 py-2 rounded-md shadow">
            <span class="text-lg leading-none">&#9776;</span>
            <span>Menu</span>
        </button>
    </div>
    <div class="w-full p-4 md:p-6 flex flex-col lg:flex-row items-stretch lg:items-start gap-4 lg:gap-6">
        <div id="mobileOverlay" class="hidden fixed inset-0 bg-black/40 z-40 lg:hidden"></div>
        <div id="sideNav" class="fixed top-0 left-0 z-50 h-full w-72 max-w-[85%] bg-blue-900 p-4 rounded-r-md transform -translate-x-full transition-transform duration-300 lg:static lg:translate-x-0 lg:h-auto lg:w-1/5 lg:rounded-md">
            <div class="lg:hidden flex justify-end mb-3">
                <button id="closeSidebar" type="button" class="bg-white text-blue-900 px-3 py-1 rounded-md font-semibold">Close</button>
            </div>
            <?php include 'frontend/navbar_admin.php'; ?>
        </div>
        <div class="w-full lg:w-4/5 mt-2">
            <h1 class="text-3xl font-bold">Admin Dashboard</h1>
            <p class="text-gray-700 mt-1">Welcome, <?php echo htmlspecialchars(trim($admin_name)); ?>. Manage users, products, and orders from one place.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mt-6">
                <div class="bg-white rounded-md border border-gray-300 p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Total Users</p>
                    <p class="text-2xl font-bold mt-1"><?php echo $total_users; ?></p>
                </div>
                <div class="bg-white rounded-md border border-gray-300 p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Total Products</p>
                    <p class="text-2xl font-bold mt-1"><?php echo $total_products; ?></p>
                </div>
                <div class="bg-white rounded-md border border-gray-300 p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Total Orders</p>
                    <p class="text-2xl font-bold mt-1"><?php echo $total_orders; ?></p>
                </div>
                <div class="bg-white rounded-md border border-gray-300 p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Total Revenue</p>
                    <p class="text-2xl font-bold mt-1">Rs.<?php echo number_format($total_revenue, 2); ?></p>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mt-6">
                <div class="xl:col-span-2 bg-white border border-gray-300 rounded-md shadow-sm p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-xl font-bold">Ordered Products</h2>
                        <a href="manage_products.php" class="text-blue-600 hover:underline">Manage products</a>
                    </div>

                    <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-300">
                    <thead>
                        <tr class="bg-gray-200">
                            <th class="text-left p-3 border border-gray-300">Order ID</th>
                            <th class="text-left p-3 border border-gray-300">Product Name</th>
                            <th class="text-left p-3 border border-gray-300">Product Price</th>
                            <th class="text-left p-3 border border-gray-300">Product Image</th>
                             <th class="text-left p-3 border border-gray-300">Person Name</th>
                            <th class="text-left p-3 border border-gray-300">Person ID</th>
                            <th class="text-left p-3 border border-gray-300">Person Email</th>
                            <th class="text-left p-3 border border-gray-300">Person Phone</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders_result && mysqli_num_rows($orders_result) > 0) { ?>
                            <?php while ($order = mysqli_fetch_assoc($orders_result)) { ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="p-3 border border-gray-300"><?php echo $order['order_id']; ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['product_name']); ?></td>
                                    <td class="p-3 border border-gray-300">Rs.<?php echo number_format($order['unit_price'], 2); ?></td>
                                    <td class="p-3 border border-gray-300">
                                        <img src="upload/product/<?php echo $order['image']; ?>" alt="<?php echo htmlspecialchars($order['product_name']); ?>" class="w-14 h-14 object-cover rounded-md">
                                    </td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['person_name']); ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo $order['user_id']; ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['email']); ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['phone']); ?></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="8" class="p-3 border border-gray-300 text-center text-gray-500">No orders yet.</td>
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
                            <a href="add_products.php" class="bg-blue-600 text-white text-center px-3 py-2 rounded-md hover:bg-blue-700">Add Product</a>
                            <a href="manage_products.php" class="bg-indigo-600 text-white text-center px-3 py-2 rounded-md hover:bg-indigo-700">Manage Products</a>
                            <a href="manage_users.php" class="bg-emerald-600 text-white text-center px-3 py-2 rounded-md hover:bg-emerald-700">Manage Users</a>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-300 rounded-md shadow-sm p-4">
                        <h2 class="text-xl font-semibold mb-3">Recent Users</h2>
                        <?php if ($recent_users_result && mysqli_num_rows($recent_users_result) > 0) { ?>
                            <div class="space-y-3">
                                <?php while ($u = mysqli_fetch_assoc($recent_users_result)) { ?>
                                    <div class="border border-gray-200 rounded-md p-2">
                                        <p class="font-semibold text-sm"><?php echo htmlspecialchars($u['full_name']); ?></p>
                                        <p class="text-xs text-gray-600"><?php echo htmlspecialchars($u['email']); ?></p>
                                        <p class="text-xs text-gray-500 mt-1">Role: <?php echo htmlspecialchars($u['role']); ?> | Status: <?php echo htmlspecialchars($u['status']); ?></p>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } else { ?>
                            <p class="text-gray-500">No users found.</p>
                        <?php } ?>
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

    if (!menuToggle || !sideNav || !mobileOverlay || !closeSidebar) return;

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

    menuToggle.addEventListener('click', openMenu);
    closeSidebar.addEventListener('click', closeMenu);
    mobileOverlay.addEventListener('click', closeMenu);

    navLinks.forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 1024) {
                closeMenu();
            }
        });
    });
})();
</script>
</body>
</html>
<?php mysqli_close($conn); ?>


