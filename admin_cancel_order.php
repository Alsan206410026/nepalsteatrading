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

$order_id = (int)($_GET['id'] ?? 0);
$cancel_reason = trim($_POST['cancel_reason'] ?? '');

if ($order_id <= 0) {
    header("Location: admin_dashboard.php?cancel_status=invalid");
    exit;
}

// Fetch order details
$order_stmt = mysqli_prepare($conn, "SELECT user_id, is_delivered FROM orders WHERE id = ?");
mysqli_stmt_bind_param($order_stmt, 'i', $order_id);
mysqli_stmt_execute($order_stmt);
$order_result = mysqli_stmt_get_result($order_stmt);
$order = mysqli_fetch_assoc($order_result);
mysqli_stmt_close($order_stmt);

if (!$order) {
    header("Location: admin_dashboard.php?cancel_status=notfound");
    exit;
}

if ((int)$order['is_delivered'] === 1) {
    header("Location: admin_dashboard.php?cancel_status=locked");
    exit;
}

// If form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($cancel_reason)) {
        $message = 'Please select a cancellation reason.';
        $messagetype = 'error';
    } else {
        // Determine notification message based on reason
        if ($cancel_reason === 'out_of_stock') {
            $notification_message = 'Order #' . $order_id . ' has been cancelled due to out of stock. We apologize for the inconvenience.';
        } elseif ($cancel_reason === 'customer_request') {
            $notification_message = 'Order #' . $order_id . ' has been cancelled as per your request.';
        } else {
            $notification_message = 'Order #' . $order_id . ' has been cancelled. Reason: ' . htmlspecialchars($cancel_reason);
        }

        // Update order with cancel reason
        $user_id = (int)$order['user_id'];
        $update_stmt = mysqli_prepare($conn, "UPDATE orders SET cancel_reason = ?, is_delivered = 2 WHERE id = ?");
        if ($update_stmt) {
            $cancelled_status = 2; // Mark as cancelled
            mysqli_stmt_bind_param($update_stmt, 'si', $cancel_reason, $order_id);
            if (mysqli_stmt_execute($update_stmt)) {
                // Delete existing notifications for this order
                $delete_notif_stmt = mysqli_prepare($conn, "DELETE FROM order_notifications WHERE order_id = ?");
                if ($delete_notif_stmt) {
                    mysqli_stmt_bind_param($delete_notif_stmt, 'i', $order_id);
                    mysqli_stmt_execute($delete_notif_stmt);
                    mysqli_stmt_close($delete_notif_stmt);
                }

                // Insert new cancellation notification
                $notify_stmt = mysqli_prepare($conn, "INSERT INTO order_notifications (user_id, order_id, message, is_read) VALUES (?, ?, ?, 0)");
                if ($notify_stmt) {
                    mysqli_stmt_bind_param($notify_stmt, 'iis', $user_id, $order_id, $notification_message);
                    mysqli_stmt_execute($notify_stmt);
                    mysqli_stmt_close($notify_stmt);
                }

                mysqli_stmt_close($update_stmt);
                header("Location: admin_dashboard.php?cancel_status=success");
                exit;
            } else {
                $message = 'Error cancelling order: ' . mysqli_error($conn);
                $messagetype = 'error';
            }
            mysqli_stmt_close($update_stmt);
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Order</title>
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
            <div class="flex items-center justify-between mb-4">
                <h1 class="text-2xl font-bold">Cancel Order #<?php echo $order_id; ?></h1>
                <a href="admin_dashboard.php" class="bg-gray-700 text-white px-3 py-2 rounded-md">Back to Dashboard</a>
            </div>

            <?php if (isset($message)) { ?>
                <div class="p-4 rounded-md mb-4 <?php echo $messagetype === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php } ?>

            <div class="bg-white border border-gray-300 rounded-md shadow-md p-6">
                <div class="mb-6 p-4 bg-orange-50 border border-orange-200 rounded-md">
                    <p class="text-orange-800">
                        <strong>⚠️ Warning:</strong> You are about to cancel order #<?php echo $order_id; ?>. 
                        The customer will be notified about the cancellation with the reason you select.
                    </p>
                </div>

                <form action="admin_cancel_order.php?id=<?php echo $order_id; ?>" method="POST" class="max-w-md">
                    <div class="mb-6">
                        <label for="cancel_reason" class="block text-gray-700 font-bold mb-3">Cancellation Reason:</label>
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <input type="radio" id="reason_stock" name="cancel_reason" value="out_of_stock" class="w-4 h-4 text-orange-600 focus:ring-orange-500" required>
                                <label for="reason_stock" class="ml-3 text-gray-700 cursor-pointer">
                                    <span class="font-semibold">Out of Stock</span>
                                    <span class="text-sm text-gray-600 block">Customer will be notified that product is unavailable</span>
                                </label>
                            </div>
                            <div class="flex items-center">
                                <input type="radio" id="reason_customer" name="cancel_reason" value="customer_request" class="w-4 h-4 text-orange-600 focus:ring-orange-500" required>
                                <label for="reason_customer" class="ml-3 text-gray-700 cursor-pointer">
                                    <span class="font-semibold">Customer Request</span>
                                    <span class="text-sm text-gray-600 block">Customer requested cancellation</span>
                                </label>
                            </div>
                            <div class="flex items-center">
                                <input type="radio" id="reason_payment" name="cancel_reason" value="payment_issue" class="w-4 h-4 text-orange-600 focus:ring-orange-500" required>
                                <label for="reason_payment" class="ml-3 text-gray-700 cursor-pointer">
                                    <span class="font-semibold">Payment Issue</span>
                                    <span class="text-sm text-gray-600 block">Payment could not be processed</span>
                                </label>
                            </div>
                            <div class="flex items-center">
                                <input type="radio" id="reason_other" name="cancel_reason" value="other" class="w-4 h-4 text-orange-600 focus:ring-orange-500" required>
                                <label for="reason_other" class="ml-3 text-gray-700 cursor-pointer">
                                    <span class="font-semibold">Other</span>
                                    <span class="text-sm text-gray-600 block">Other reason</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <button type="submit" class="flex-1 bg-orange-600 hover:bg-orange-700 text-white font-bold py-2 px-4 rounded-md">
                            Confirm Cancellation
                        </button>
                        <a href="admin_dashboard.php" class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded-md text-center">
                            Cancel
                        </a>
                    </div>
                </form>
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
