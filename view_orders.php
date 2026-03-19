<?php
require 'connection.php';
session_start();

if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
	header("Location: login.php");
	exit;
}

if ($_SESSION['role'] !== 'user') {
	header("Location: admin_dashboard.php");
	exit;
}

$user_id = (int)$_SESSION['user_id'];

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS orders (
	id INT AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	product_id INT NOT NULL,
	quantity INT NOT NULL DEFAULT 1,
	unit_price DECIMAL(10,2) NOT NULL,
	total_price DECIMAL(10,2) NOT NULL,
	is_delivered TINYINT(1) NOT NULL DEFAULT 0,
	cancel_reason VARCHAR(255),
	deleted_by_admin TINYINT(1) DEFAULT 0,
	deleted_by_user TINYINT(1) DEFAULT 0,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$delivery_column_check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'is_delivered'");
if ($delivery_column_check && mysqli_num_rows($delivery_column_check) === 0) {
	mysqli_query($conn, "ALTER TABLE orders ADD COLUMN is_delivered TINYINT(1) NOT NULL DEFAULT 0");
}

$cancel_reason_check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'cancel_reason'");
if ($cancel_reason_check && mysqli_num_rows($cancel_reason_check) === 0) {
	mysqli_query($conn, "ALTER TABLE orders ADD COLUMN cancel_reason VARCHAR(255)");
}

$deleted_by_admin_check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'deleted_by_admin'");
if ($deleted_by_admin_check && mysqli_num_rows($deleted_by_admin_check) === 0) {
	mysqli_query($conn, "ALTER TABLE orders ADD COLUMN deleted_by_admin TINYINT(1) DEFAULT 0");
}

$deleted_by_user_check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'deleted_by_user'");
if ($deleted_by_user_check && mysqli_num_rows($deleted_by_user_check) === 0) {
	mysqli_query($conn, "ALTER TABLE orders ADD COLUMN deleted_by_user TINYINT(1) DEFAULT 0");
}

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS order_notifications (
	id INT AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	order_id INT NOT NULL,
	message VARCHAR(255) NOT NULL,
	is_read TINYINT(1) NOT NULL DEFAULT 0,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	UNIQUE KEY unique_user_order (user_id, order_id)
)");

if (isset($_GET['read_notification'])) {
	$notification_id = (int)$_GET['read_notification'];
	if ($notification_id > 0) {
		$read_stmt = mysqli_prepare($conn, "UPDATE order_notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
		if ($read_stmt) {
			mysqli_stmt_bind_param($read_stmt, 'ii', $notification_id, $user_id);
			mysqli_stmt_execute($read_stmt);
			mysqli_stmt_close($read_stmt);
		}
	}
	header("Location: view_orders.php");
	exit;
}

if (isset($_GET['read_all_notifications'])) {
	$read_all_stmt = mysqli_prepare($conn, "UPDATE order_notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
	if ($read_all_stmt) {
		mysqli_stmt_bind_param($read_all_stmt, 'i', $user_id);
		mysqli_stmt_execute($read_all_stmt);
		mysqli_stmt_close($read_all_stmt);
	}
	header("Location: view_orders.php");
	exit;
}

$page_message = '';
$page_message_type = 'error';
if (isset($_GET['cancel_status'])) {
	if ($_GET['cancel_status'] === 'success') {
		$page_message = 'Order canceled successfully.';
		$page_message_type = 'success';
	} elseif ($_GET['cancel_status'] === 'locked') {
		$page_message = 'This order is already delivered. You cannot cancel it now.';
		$page_message_type = 'error';
	} elseif ($_GET['cancel_status'] === 'notfound') {
		$page_message = 'Order not found.';
		$page_message_type = 'error';
	} elseif ($_GET['cancel_status'] === 'invalid') {
		$page_message = 'Invalid order id.';
		$page_message_type = 'error';
	} elseif ($_GET['cancel_status'] === 'error') {
		$page_message = 'Unable to cancel order right now.';
		$page_message_type = 'error';
	}
}

if (isset($_GET['delete_status'])) {
	if ($_GET['delete_status'] === 'success') {
		$page_message = 'Order deleted from history successfully.';
		$page_message_type = 'success';
	} elseif ($_GET['delete_status'] === 'notdelivered') {
		$page_message = 'Only completed orders (delivered or cancelled) can be removed from history.';
		$page_message_type = 'error';
	} elseif ($_GET['delete_status'] === 'notfound') {
		$page_message = 'Order not found.';
		$page_message_type = 'error';
	} elseif ($_GET['delete_status'] === 'invalid') {
		$page_message = 'Invalid order id.';
		$page_message_type = 'error';
	} elseif ($_GET['delete_status'] === 'error') {
		$page_message = 'Unable to delete order history right now.';
		$page_message_type = 'error';
	}
}

$notifications_stmt = mysqli_prepare($conn, "
	SELECT n.id, n.order_id, n.message, n.is_read, n.created_at, p.product_name
	FROM order_notifications n
	LEFT JOIN orders o ON o.id = n.order_id
	LEFT JOIN products p ON p.id = o.product_id
	WHERE n.user_id = ?
	ORDER BY n.id DESC
");
mysqli_stmt_bind_param($notifications_stmt, 'i', $user_id);
mysqli_stmt_execute($notifications_stmt);
$notifications_result = mysqli_stmt_get_result($notifications_stmt);

$notifications = [];
$unread_notifications = 0;
if ($notifications_result) {
	while ($n = mysqli_fetch_assoc($notifications_result)) {
		if ((int)$n['is_read'] === 0) {
			$unread_notifications += 1;
		}
		$notifications[] = $n;
	}
}
mysqli_stmt_close($notifications_stmt);

$stmt = mysqli_prepare($conn, "
	SELECT
		o.id AS order_id,
		p.product_name,
		p.image,
		o.unit_price,
		o.quantity,
		o.total_price,
		o.is_delivered,
		o.cancel_reason,
		o.created_at
	FROM orders o
	INNER JOIN products p ON p.id = o.product_id
	WHERE o.user_id = ? AND o.deleted_by_user = 0
	ORDER BY o.id DESC
");

mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$orders_result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>View Orders</title>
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
            <?php include 'frontend/navbar_user.php'; ?>
		</div>

		<div class="w-full lg:w-4/5 mt-2">
			<div class="flex items-start justify-between gap-4">
				<div>
					<h1 class="text-2xl font-bold">My Orders</h1>
					<p class="text-gray-700">These are only your orders from this website.</p>
				</div>
				<div class="relative" id="notificationWrap">
					<button id="notificationBtn" type="button" class="relative bg-white border border-gray-300 rounded-md px-3 py-2 shadow-sm">
						<span class="text-xl">🔔</span>
						<?php if ($unread_notifications > 0) { ?>
							<span class="absolute -top-2 -right-2 min-w-5 h-5 px-1 rounded-full bg-red-600 text-white text-xs font-bold flex items-center justify-center"><?php echo $unread_notifications; ?></span>
						<?php } ?>
					</button>

					<div id="notificationPanel" class="hidden absolute right-0 mt-2 w-80 max-w-[90vw] bg-white border border-gray-300 rounded-md shadow-lg z-20">
						<div class="p-3 border-b border-gray-200 flex items-center justify-between">
							<p class="font-semibold">Notifications</p>
							<a href="view_orders.php?read_all_notifications=1" class="text-xs text-blue-600 hover:underline">Mark all as read</a>
						</div>
						<div class="max-h-80 overflow-y-auto">
							<?php if (!empty($notifications)) { ?>
								<?php foreach ($notifications as $n) { ?>
									<div class="p-3 border-b border-gray-100 <?php echo ((int)$n['is_read'] === 0) ? 'bg-red-50' : 'bg-white'; ?>">
										<p class="text-sm font-semibold text-gray-800">Order #<?php echo $n['order_id']; ?><?php if (!empty($n['product_name'])) { ?> - <?php echo htmlspecialchars($n['product_name']); ?><?php } ?></p>
										<p class="text-sm text-gray-700 mt-1"><?php echo htmlspecialchars($n['message']); ?></p>
										<div class="mt-2 flex items-center justify-between">
											<span class="text-xs text-gray-500"><?php echo $n['created_at']; ?></span>
											<?php if ((int)$n['is_read'] === 0) { ?>
												<a href="view_orders.php?read_notification=<?php echo $n['id']; ?>" class="text-xs text-blue-600 hover:underline">Mark read</a>
											<?php } else { ?>
												<span class="text-xs text-gray-500">Read</span>
											<?php } ?>
										</div>
									</div>
								<?php } ?>
							<?php } else { ?>
								<div class="p-3 text-sm text-gray-500">No notifications yet.</div>
							<?php } ?>
						</div>
					</div>
				</div>
			</div>
			<?php if ($page_message !== '') { ?>
				<div class="mt-3 p-2 rounded-md <?php echo $page_message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
					<?php echo $page_message; ?>
				</div>
			<?php } ?>

			<div class="mt-6 overflow-x-auto">
				<table class="min-w-full bg-white border border-gray-300">
					<thead>
						<tr class="bg-gray-200">
							<th class="text-left p-3 border border-gray-300">Order ID</th>
							<th class="text-left p-3 border border-gray-300">Product</th>
							<th class="text-left p-3 border border-gray-300">Image</th>
							<th class="text-left p-3 border border-gray-300">Unit Price</th>
							<th class="text-left p-3 border border-gray-300">Quantity</th>
							<th class="text-left p-3 border border-gray-300">Total</th>
							<th class="text-left p-3 border border-gray-300">Status</th>
							<th class="text-left p-3 border border-gray-300">Ordered At</th>
							<th class="text-left p-3 border border-gray-300">Action</th>
						</tr>
					</thead>
					<tbody>
						<?php if ($orders_result && mysqli_num_rows($orders_result) > 0) { ?>
							<?php while ($order = mysqli_fetch_assoc($orders_result)) { ?>
								<?php 
									$is_delivered = (int)$order['is_delivered'];
									$is_cancelled = !empty($order['cancel_reason']);
									$row_class = 'hover:bg-gray-50';
									if ($is_delivered === 1) {
										$row_class = 'bg-green-100';
									} elseif ($is_cancelled) {
										$row_class = 'bg-red-100';
									}
								?>
								<tr class="<?php echo $row_class; ?>">
									<td class="p-3 border border-gray-300"><?php echo $order['order_id']; ?></td>
									<td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['product_name']); ?></td>
									<td class="p-3 border border-gray-300">
										<img src="upload/product/<?php echo htmlspecialchars($order['image']); ?>" alt="<?php echo htmlspecialchars($order['product_name']); ?>" class="w-14 h-14 object-cover rounded-md">
									</td>
									<td class="p-3 border border-gray-300">Rs.<?php echo number_format($order['unit_price'], 2); ?></td>
									<td class="p-3 border border-gray-300 text-center font-semibold"><?php echo $order['quantity']; ?></td>
									<td class="p-3 border border-gray-300 text-blue-600 font-semibold">Rs.<?php echo number_format($order['total_price'], 2); ?></td>
									<td class="p-3 border border-gray-300 font-semibold">
										<?php if ($is_cancelled) { ?>
											<span class="inline-block px-2 py-1 bg-red-600 text-white rounded-md text-sm">Cancelled</span>
										<?php } else if ($is_delivered === 1) { ?>
											<span class="inline-block px-2 py-1 bg-green-600 text-white rounded-md text-sm">Ready to deliver</span>
										<?php } else { ?>
											<span class="inline-block px-2 py-1 bg-yellow-600 text-white rounded-md text-sm">Order placed</span>
										<?php } ?>
									</td>
									<td class="p-3 border border-gray-300"><?php echo $order['created_at']; ?></td>
									<td class="p-3 border border-gray-300">
										<div class="flex flex-col sm:flex-row gap-2">
											<?php if ($is_cancelled || $is_delivered === 1) { ?>
												<!-- Order is completed (either delivered or cancelled) - allow delete from history -->
												<a href="view_orders_product_history_delete.php?id=<?php echo $order['order_id']; ?>" onclick="return confirm('Delete this order from history?');" class="inline-block px-2 py-1 rounded-md bg-red-600 hover:bg-red-700 text-white text-xs">Delete History</a>
											<?php } else { ?>
												<!-- Order is pending - only allow cancel, not delete yet -->
												<a href="view_orders_cancel.php?id=<?php echo $order['order_id']; ?>" onclick="return confirm('Cancel this order?');" class="inline-block px-2 py-1 rounded-md bg-orange-500 hover:bg-orange-600 text-white text-xs">Cancel</a>
											<?php } ?>
										</div>
									</td>
								</tr>
							<?php } ?>
						<?php } else { ?>
							<tr>
								<td colspan="9" class="p-3 border border-gray-300 text-center text-gray-500">You have not ordered any products yet.</td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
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
<script>
(function () {
	const notificationBtn = document.getElementById('notificationBtn');
	const notificationPanel = document.getElementById('notificationPanel');
	const notificationWrap = document.getElementById('notificationWrap');

	if (!notificationBtn || !notificationPanel || !notificationWrap) return;

	notificationBtn.addEventListener('click', function () {
		notificationPanel.classList.toggle('hidden');
	});

	document.addEventListener('click', function (event) {
		if (!notificationWrap.contains(event.target)) {
			notificationPanel.classList.add('hidden');
		}
	});
})();
</script>
</body>
</html>
<?php
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>



