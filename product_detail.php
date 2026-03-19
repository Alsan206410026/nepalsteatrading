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

function encodeProductToken($product_id, $user_id) {
	$raw = ((int)$product_id * 89) + ((int)$user_id * 11) + 5;
	return strtoupper(base_convert((string)$raw, 10, 36));
}

function decodeProductToken($token, $user_id) {
	if (!is_string($token) || $token === '') {
		return 0;
	}

	$raw = base_convert(strtolower($token), 36, 10);
	if (!is_numeric($raw)) {
		return 0;
	}

	$raw_int = (int)$raw;
	$candidate = $raw_int - (((int)$user_id * 11) + 5);
	if ($candidate <= 0 || ($candidate % 89) !== 0) {
		return 0;
	}

	return (int)($candidate / 89);
}

$user_id = (int)$_SESSION['user_id'];

if (!isset($_GET['pid']) && !isset($_GET['id'])) {
	header("Location: view_products.php");
	exit;
}

$product_id = 0;
if (isset($_GET['pid'])) {
	$product_id = decodeProductToken($_GET['pid'], $user_id);
} elseif (isset($_GET['id'])) {
	// Legacy fallback for old links.
	$product_id = (int)$_GET['id'];
}

if ($product_id <= 0) {
	header("Location: view_products.php");
	exit;
}

$stmt = mysqli_prepare($conn, "SELECT id, image, product_name, price, price_unit, custom_unit, description, stock FROM products WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $product_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$unit_text = '';
if ($product) {
	$unit_text = trim($product['price_unit'] ?? '');
	if ($unit_text === 'custom') {
		$unit_text = trim($product['custom_unit'] ?? '');
	}
}

if (!$product) {
	header("Location: view_products.php");
	exit;
}

$product_token = encodeProductToken((int)$product['id'], $user_id);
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
	<?php $header_is_home = false; include 'frontend/nepalitea_header.php'; ?>

	<div class="w-full p-4 md:p-6">
		<div class="max-w-6xl mx-auto mt-2">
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
						<p class="text-2xl text-green-700 font-semibold mt-3">Rs.<?php echo number_format($product['price'], 2); ?><?php echo !empty($unit_text) ? ' ' . htmlspecialchars($unit_text) : ''; ?></p>

						<?php if ((int)$product['stock'] <= 0) { ?>
							<div class="mt-4 p-3 bg-red-100 border border-red-400 rounded-md">
								<p class="text-red-700 font-semibold">⚠️ Out of Stock</p>
								<p class="text-red-600 text-sm mt-1">This product is currently unavailable. If you have any query, please fill the form in the home page contact section and contact us. When it becomes available, we will contact you.</p>
							</div>
						<?php } else { ?>
							<div class="mt-4 p-3 bg-green-100 border border-green-400 rounded-md">
								<p class="text-green-700 font-semibold">✓ In Stock</p>
							</div>
						<?php } ?>

						<div class="mt-5">
							<h3 class="text-lg font-semibold text-gray-800 mb-2">Description</h3>
							<p class="text-gray-700 leading-relaxed whitespace-pre-wrap break-words"><?php echo htmlspecialchars($product['description']); ?></p>
						</div>

						<div class="mt-6 flex flex-col sm:flex-row gap-3">
							<?php if ((int)$product['stock'] <= 0) { ?>
								<button disabled class="bg-gray-400 text-white px-4 py-2 rounded-md text-center cursor-not-allowed w-full">Out of Stock</button>
							<?php } else { ?>
								<a href="view_products.php?add_to_cart=<?php echo urlencode($product_token); ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md text-center">Add to Cart</a>
								<a href="buy_now.php?pid=<?php echo urlencode($product_token); ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-center">Buy Now</a>
							<?php } ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Footer -->
	<footer class="bg-gray-900 text-white py-12 px-4 md:px-8 mt-12">
		<div class="max-w-7xl mx-auto text-center">
			<p class="mb-6 text-lg">&copy; 2025 Nepal's Tea Trading. All rights reserved.</p>
			<ul class="flex justify-center gap-8 mb-8 flex-wrap">
				<li><a href="index.php#home" class="hover:text-emerald-400 transition font-semibold">Home</a></li>
				<li><a href="index.php#products" class="hover:text-emerald-400 transition font-semibold">Products</a></li>
				<li><a href="index.php#contactpage" class="hover:text-emerald-400 transition font-semibold">Contact</a></li>
			</ul>
		</div>
	</footer>

	<script src="nepalsteatrading.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>
