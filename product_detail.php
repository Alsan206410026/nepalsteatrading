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

if (!isset($_GET['id'])) {
	header("Location: view_products.php");
	exit;
}

$product_id = (int)$_GET['id'];
if ($product_id <= 0) {
	header("Location: view_products.php");
	exit;
}

$stmt = mysqli_prepare($conn, "SELECT id, image, product_name, price, description, stock FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
	header("Location: view_products.php");
	exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Product Details</title>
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
			<div class="flex items-center justify-between mb-4">
				<h1 class="text-2xl font-bold">Product Details</h1>
				<a href="view_products.php" class="bg-gray-700 text-white px-3 py-2 rounded-md">Back to Products</a>
			</div>

			<div class="bg-white border border-gray-300 rounded-md shadow-md overflow-hidden">
				<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 p-4 sm:p-6">
					<!-- Image Section (Left on desktop, Top on mobile) -->
					<div class="flex items-center justify-center">
						<div class="w-full bg-gray-100 rounded-md p-4 relative">
							<img src="upload/product/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" class="w-full max-h-[34rem] object-contain rounded-md">
							<?php if ((int)$product['stock'] <= 0) { ?>
								<div class="absolute top-0 right-0 bg-red-600 text-white px-3 py-1 rounded-bl-md font-bold text-sm">
									OUT OF STOCK
								</div>
							<?php } ?>
						</div>
					</div>

					<!-- Details Section (Right on desktop, Bottom on mobile) -->
					<div class="flex flex-col justify-start">
						<h2 class="text-3xl font-bold text-gray-900"><?php echo htmlspecialchars($product['product_name']); ?></h2>
						<p class="text-2xl text-green-700 font-semibold mt-3">Rs.<?php echo number_format($product['price'], 2); ?></p>

						<?php if ((int)$product['stock'] <= 0) { ?>
							<div class="mt-4 p-3 bg-red-100 border border-red-400 rounded-md">
								<p class="text-red-700 font-semibold">⚠️ Out of Stock</p>
								<p class="text-red-600 text-sm mt-1">This product is currently unavailable. You can still place an order and we will call you when it's available.</p>
							</div>
						<?php } else { ?>
							<div class="mt-4 p-3 bg-green-100 border border-green-400 rounded-md">
								<p class="text-green-700 font-semibold">✓ In Stock (<?php echo $product['stock']; ?> available)</p>
							</div>
						<?php } ?>

						<div class="mt-5">
							<h3 class="text-lg font-semibold text-gray-800 mb-2">Description</h3>
							<p class="text-gray-700 leading-relaxed whitespace-pre-wrap break-words"><?php echo htmlspecialchars($product['description']); ?></p>
						</div>

						<div class="mt-6 flex flex-col sm:flex-row gap-3">
							<?php if ((int)$product['stock'] <= 0) { ?>
								<button disabled class="bg-gray-400 text-white px-4 py-2 rounded-md text-center cursor-not-allowed">Out of Stock</button>
								<button disabled class="bg-gray-400 text-white px-4 py-2 rounded-md text-center cursor-not-allowed">Out of Stock</button>
							<?php } else { ?>
								<a href="view_products.php?add_to_cart=<?php echo $product['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-center">Add to Cart</a>
								<a href="buy_now.php?id=<?php echo $product['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-center">Buy Now</a>
							<?php } ?>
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
