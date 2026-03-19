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

if (isset($_GET['delete_status'])) {
    if ($_GET['delete_status'] === 'success') {
        $message = 'Order deleted from history successfully.';
        $messagetype = 'success';
    } elseif ($_GET['delete_status'] === 'notdelivered') {
        $message = 'Only completed orders (delivered or cancelled) can be deleted from history.';
        $messagetype = 'error';
    } elseif ($_GET['delete_status'] === 'notfound') {
        $message = 'Order not found.';
        $messagetype = 'error';
    } elseif ($_GET['delete_status'] === 'invalid') {
        $message = 'Invalid order id.';
        $messagetype = 'error';
    } elseif ($_GET['delete_status'] === 'error') {
        $message = 'Unable to delete order right now.';
        $messagetype = 'error';
    }
}

if (isset($_GET['cancel_status'])) {
    if ($_GET['cancel_status'] === 'success') {
        $message = 'Order cancelled successfully. Customer has been notified.';
        $messagetype = 'success';
    } elseif ($_GET['cancel_status'] === 'locked') {
        $message = 'Cannot cancel delivered orders.';
        $messagetype = 'error';
    } elseif ($_GET['cancel_status'] === 'notfound') {
        $message = 'Order not found.';
        $messagetype = 'error';
    } elseif ($_GET['cancel_status'] === 'invalid') {
        $message = 'Invalid order id.';
        $messagetype = 'error';
    } elseif ($_GET['cancel_status'] === 'error') {
        $message = 'Unable to cancel order right now.';
        $messagetype = 'error';
    }
}

$admin_name = (isset($_SESSION['first_name']) ? $_SESSION['first_name'] : 'Admin') . ' ' . (isset($_SESSION['last_name']) ? $_SESSION['last_name'] : '');

// All database tables are created automatically in connection.php

if (isset($_GET['toggle_delivery'])) {
    $order_id = (int)$_GET['toggle_delivery'];
    if ($order_id > 0) {
        $current_stmt = mysqli_prepare($conn, "SELECT user_id, is_delivered, cancel_reason FROM orders WHERE id = ? AND deleted_by_admin = 0");
        if ($current_stmt) {
            mysqli_stmt_bind_param($current_stmt, 'i', $order_id);
            mysqli_stmt_execute($current_stmt);
            $current_result = mysqli_stmt_get_result($current_stmt);
            $current_order = mysqli_fetch_assoc($current_result);
            mysqli_stmt_close($current_stmt);

            if ($current_order) {
                $is_delivered = (int)$current_order['is_delivered'] === 1;
                $is_cancelled = !empty($current_order['cancel_reason']);

                // One-way delivery action: only pending orders can be marked as delivered.
                if (!$is_delivered && !$is_cancelled) {
                    $toggle_stmt = mysqli_prepare($conn, "UPDATE orders SET is_delivered = 1 WHERE id = ?");
                    if ($toggle_stmt) {
                        mysqli_stmt_bind_param($toggle_stmt, 'i', $order_id);
                        mysqli_stmt_execute($toggle_stmt);
                        mysqli_stmt_close($toggle_stmt);
                    }

                    $notify_message = 'Order #' . $order_id . ' is ready to send.';
                    $notify_stmt = mysqli_prepare($conn, "INSERT INTO order_notifications (user_id, order_id, message, is_read) VALUES (?, ?, ?, 0) ON DUPLICATE KEY UPDATE message = VALUES(message), is_read = 0, created_at = CURRENT_TIMESTAMP");
                    if ($notify_stmt) {
                        $notify_user_id = (int)$current_order['user_id'];
                        mysqli_stmt_bind_param($notify_stmt, 'iis', $notify_user_id, $order_id, $notify_message);
                        mysqli_stmt_execute($notify_stmt);
                        mysqli_stmt_close($notify_stmt);
                    }
                }
            }
        }
    }
    header("Location: admin_dashboard.php");
    exit;
}

$users_count_result = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users");
$products_count_result = mysqli_query($conn, "SELECT COUNT(*) AS c FROM products");
$orders_count_result = mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders WHERE deleted_by_admin = 0");
$revenue_result = mysqli_query($conn, "
        SELECT COALESCE(SUM(total_price), 0) AS total
        FROM orders
        WHERE deleted_by_admin = 0
            AND is_delivered = 1
            AND (cancel_reason IS NULL OR cancel_reason = '')
");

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
        o.is_delivered,
        o.cancel_reason,
        u.id AS user_id,
        CONCAT(u.first_name, ' ', u.last_name) AS person_name,
        u.email,
        u.phone
    FROM orders o
    INNER JOIN products p ON p.id = o.product_id
    INNER JOIN users u ON u.id = o.user_id
    WHERE o.deleted_by_admin = 0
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
        <div id="sideNav" class="fixed top-0 left-0 z-50 h-full w-72 max-w-[85%] bg-blue-900 p-4 rounded-r-md transform -translate-x-full transition-transform duration-300 lg:sticky lg:top-4 lg:self-start lg:translate-x-0 lg:h-auto lg:w-1/5 lg:rounded-md">
            <div class="lg:hidden flex justify-end mb-3">
                <button id="closeSidebar" type="button" class="bg-white text-blue-900 px-3 py-1 rounded-md font-semibold">Close</button>
            </div>
            <?php include 'frontend/navbar_admin.php'; ?>
        </div>
        <div class="w-full lg:w-4/5 mt-2">
            <h1 class="text-3xl font-bold">Admin Dashboard</h1>
            <p class="text-gray-700 mt-1">Welcome, <?php echo htmlspecialchars(trim($admin_name)); ?>. Manage users, products, and orders from one place.</p>
            <?php if ($message !== '') { ?>
                <div class="mt-3 p-2 rounded-md <?php echo $messagetype === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php } ?>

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
                            <th class="text-left p-3 border border-gray-300">Unit Price</th>
                            <th class="text-left p-3 border border-gray-300">Quantity</th>
                            <th class="text-left p-3 border border-gray-300">Total Price</th>
                            <th class="text-left p-3 border border-gray-300">Product Image</th>
                             <th class="text-left p-3 border border-gray-300">Person Name</th>
                            <th class="text-left p-3 border border-gray-300">Person ID</th>
                            <th class="text-left p-3 border border-gray-300">Person Email</th>
                            <th class="text-left p-3 border border-gray-300">Person Phone</th>
                            <th class="text-left p-3 border border-gray-300">Delivered</th>
                            <th class="text-left p-3 border border-gray-300">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders_result && mysqli_num_rows($orders_result) > 0) { ?>
                            <?php while ($order = mysqli_fetch_assoc($orders_result)) { ?>
                                <?php 
                                    $is_cancelled = !empty($order['cancel_reason']);
                                    $is_delivered = (int)$order['is_delivered'];
                                    $row_class = 'bg-white hover:bg-gray-50';
                                    if ($is_cancelled) {
                                        $row_class = 'bg-red-100';
                                    } else if ($is_delivered === 1) {
                                        $row_class = 'bg-green-100';
                                    }
                                ?>
                                <tr class="<?php echo $row_class; ?>">
                                    <td class="p-3 border border-gray-300"><?php echo $order['order_id']; ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['product_name']); ?></td>
                                    <td class="p-3 border border-gray-300">Rs.<?php echo number_format($order['unit_price'], 2); ?></td>
                                    <td class="p-3 border border-gray-300 font-semibold text-center"><?php echo $order['quantity']; ?></td>
                                    <td class="p-3 border border-gray-300 font-semibold text-blue-600">Rs.<?php echo number_format($order['total_price'], 2); ?></td>
                                    <td class="p-3 border border-gray-300">
                                        <img src="upload/product/<?php echo $order['image']; ?>" alt="<?php echo htmlspecialchars($order['product_name']); ?>" class="w-14 h-14 object-cover rounded-md">
                                    </td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['person_name']); ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo $order['user_id']; ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['email']); ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['phone']); ?></td>
                                    <td class="p-3 border border-gray-300">
                                        <?php if ($is_cancelled) { ?>
                                            <span class="inline-block px-3 py-1 rounded-md bg-red-600 text-white text-sm font-semibold">Cancelled</span>
                                        <?php } elseif ($is_delivered === 1) { ?>
                                            <span class="inline-block px-3 py-1 rounded-md bg-green-600 text-white text-sm font-semibold">On</span>
                                        <?php } else { ?>
                                            <a href="admin_dashboard.php?toggle_delivery=<?php echo $order['order_id']; ?>" class="inline-block px-3 py-1 rounded-md text-white bg-gray-500 hover:bg-gray-600">
                                                Off
                                            </a>
                                        <?php } ?>
                                    </td>
                                    <td class="p-3 border border-gray-300">
                                        <div class="flex flex-col sm:flex-row gap-2">
                                            <?php if ($is_cancelled || $is_delivered === 1) { ?>
                                                <!-- Order is completed (cancelled or delivered) - allow delete to clean history -->
                                                <a href="productdelete.php?id=<?php echo $order['order_id']; ?>" onclick="return confirm('Delete this order from history?');" class="inline-block px-2 py-1 rounded-md bg-red-600 hover:bg-red-700 text-white text-xs">Delete</a>
                                            <?php } else { ?>
                                                <!-- Order is pending - only allow cancel -->
                                                <a href="admin_cancel_order.php?id=<?php echo $order['order_id']; ?>" class="inline-block px-2 py-1 rounded-md bg-orange-600 hover:bg-orange-700 text-white text-xs">Cancel</a>
                                            <?php } ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="12" class="p-3 border border-gray-300 text-center text-gray-500">No orders yet.</td>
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
                                    <div class="border <?php echo ($u['role'] === 'admin') ? 'border-green-400 bg-green-100' : 'border-gray-200'; ?> rounded-md p-2">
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


