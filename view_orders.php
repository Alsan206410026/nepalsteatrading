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
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$stmt = mysqli_prepare($conn, "
	SELECT
		o.id AS order_id,
		p.product_name,
		p.image,
		o.unit_price,
		o.quantity,
		o.total_price,
		o.created_at
	FROM orders o
	INNER JOIN products p ON p.id = o.product_id
	WHERE o.user_id = ?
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
		<div id="sideNav" class="fixed top-0 left-0 z-50 h-full w-72 max-w-[85%] bg-blue-900 p-4 rounded-r-md transform -translate-x-full transition-transform duration-300 lg:static lg:translate-x-0 lg:h-auto lg:w-1/5 lg:rounded-md">
			<div class="lg:hidden flex justify-end mb-3">
                <button id="closeSidebar" type="button" class="bg-white text-blue-900 px-3 py-1 rounded-md font-semibold">Close</button>
            </div>
            <?php include 'frontend/navbar_user.php'; ?>
		</div>

		<div class="w-full lg:w-4/5 mt-2">
			<h1 class="text-2xl font-bold">My Orders</h1>
			<p class="text-gray-700">These are only your orders from this website.</p>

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
							<th class="text-left p-3 border border-gray-300">Ordered At</th>
						</tr>
					</thead>
					<tbody>
						<?php if ($orders_result && mysqli_num_rows($orders_result) > 0) { ?>
							<?php while ($order = mysqli_fetch_assoc($orders_result)) { ?>
								<tr class="hover:bg-gray-50">
									<td class="p-3 border border-gray-300"><?php echo $order['order_id']; ?></td>
									<td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['product_name']); ?></td>
									<td class="p-3 border border-gray-300">
										<img src="upload/product/<?php echo htmlspecialchars($order['image']); ?>" alt="<?php echo htmlspecialchars($order['product_name']); ?>" class="w-14 h-14 object-cover rounded-md">
									</td>
									<td class="p-3 border border-gray-300">Rs.<?php echo number_format($order['unit_price'], 2); ?></td>
									<td class="p-3 border border-gray-300"><?php echo $order['quantity']; ?></td>
									<td class="p-3 border border-gray-300">Rs.<?php echo number_format($order['total_price'], 2); ?></td>
									<td class="p-3 border border-gray-300"><?php echo $order['created_at']; ?></td>
								</tr>
							<?php } ?>
						<?php } else { ?>
							<tr>
								<td colspan="7" class="p-3 border border-gray-300 text-center text-gray-500">You have not ordered any products yet.</td>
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
</body>
</html>
<?php
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>



