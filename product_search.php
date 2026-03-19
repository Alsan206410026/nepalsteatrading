<?php
require 'connection.php';
session_start();

// Get search query from URL
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

if (empty($search_query)) {
    header("Location: index.php");
    exit;
}

// Search products by name
$sql = "SELECT id, image, product_name, price, price_unit, custom_unit, stock, description FROM products WHERE product_name LIKE ? ORDER BY product_name ASC";
$stmt = mysqli_prepare($conn, $sql);
$search_param = '%' . $search_query . '%';
mysqli_stmt_bind_param($stmt, 's', $search_param);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$current_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

function encodeProductToken($product_id, $user_id) {
    $raw = ((int)$product_id * 89) + ((int)$user_id * 11) + 5;
    return strtoupper(base_convert((string)$raw, 10, 36));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - Nepal's Tea Trading</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-gray-50 text-gray-900">
    <!-- Header -->
    <header class="sticky top-0 z-50 h-20 md:h-24 overflow-hidden flex items-center justify-between px-4 md:px-8 bg-white/90 backdrop-blur-md shadow-md border-b-4 border-emerald-600">
        <div class="flex h-full items-center gap-4 overflow-hidden">
            <a href="index.php" class="flex h-full items-center overflow-hidden rounded-md">
                <img src="photo/logo/logoo.png" alt="Nepal's Tea Trading" class="h-28 md:h-32 w-auto object-contain">
            </a>
        </div>

        <nav class="hidden md:flex gap-8 text-base font-medium">
            <a href="index.php#home" class="text-amber-900 hover:text-emerald-700 transition">Home</a>
            <a href="index.php#aboutpage" class="text-amber-900 hover:text-emerald-700 transition">About Us</a>
            <a href="index.php#products" class="text-amber-900 hover:text-emerald-700 transition">Products</a>
            <a href="index.php#contactpage" class="text-amber-900 hover:text-emerald-700 transition">Contact</a>
        </nav>

        <div class="flex items-center gap-3 md:gap-4">
            <form class="flex" role="search" action="product_search.php" method="GET">
                <input type="text" name="search" placeholder="🔍 Search products..." autocomplete="off"
                    class="px-3 py-2 rounded-lg border border-emerald-300 border-b-2 border-b-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <button type="submit" class="ml-2 px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition">Search</button>
            </form>
            <?php if ($is_logged_in) { ?>
                <a href="logout.php" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-semibold">Logout</a>
            <?php } else { ?>
                <a href="login.php" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition font-semibold">Login</a>
            <?php } ?>
        </div>
    </header>

    <!-- Search Results -->
    <div class="max-w-7xl mx-auto py-12 px-4 md:px-8">
        <div class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-amber-900 mb-2">Search Results</h1>
            <p class="text-gray-700">
                Found <span class="font-bold text-emerald-700"><?php echo count($products); ?></span> 
                result<?php echo count($products) !== 1 ? 's' : ''; ?> for "<span class="font-semibold"><?php echo htmlspecialchars($search_query); ?></span>"
            </p>
        </div>

        <?php if (count($products) > 0) { ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($products as $product) {
                    $is_out_of_stock = (int)$product['stock'] <= 0;
                    $unit_text = trim($product['price_unit'] ?? '');
                    $product_token = encodeProductToken((int)$product['id'], $current_user_id);
                    if ($unit_text === 'custom') {
                        $unit_text = trim($product['custom_unit'] ?? '');
                    }
                ?>
                    <div class="bg-white rounded-lg shadow-lg hover:shadow-xl transition transform hover:scale-105 overflow-hidden cursor-pointer">
                        <!-- Image Container with Out of Stock Badge -->
                        <div class="relative bg-gray-200">
                            <img src="upload/product/<?php echo htmlspecialchars($product['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                 class="w-full h-auto object-cover">
                            
                            <?php if ($is_out_of_stock) { ?>
                                <div class="absolute top-0 right-0 bg-red-600 text-white px-3 py-1 rounded-bl-md font-bold text-sm">
                                    OUT OF STOCK
                                </div>
                            <?php } ?>
                        </div>

                        <!-- Product Info -->
                        <div class="p-4">
                            <p class="font-semibold text-gray-800 mb-2 text-lg"><?php echo htmlspecialchars($product['product_name']); ?></p>
                            <p class="text-amber-700 font-bold mb-3">Rs.<?php echo number_format($product['price'], 2); ?><?php echo !empty($unit_text) ? ' ' . htmlspecialchars($unit_text) : ''; ?></p>

                            <div class="grid grid-cols-1 gap-2">
                                <a href="<?php echo $is_logged_in ? 'product_detail.php?pid=' . urlencode($product_token) : 'login.php'; ?>"
                                   class="block w-full px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition font-medium text-center">
                                    View Details
                                </a>

                                <?php if ($is_out_of_stock) { ?>
                                    <button disabled class="w-full px-4 py-2 bg-gray-400 text-white rounded-lg cursor-not-allowed font-medium text-center">
                                        Out of Stock
                                    </button>
                                <?php } else { ?>
                                    <div class="grid grid-cols-2 gap-2">
                                        <a href="<?php echo $is_logged_in ? 'view_products.php?add_to_cart=' . urlencode($product_token) : 'login.php'; ?>"
                                           class="block w-full px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium text-center text-sm">
                                            Add to Cart
                                        </a>
                                        <a href="<?php echo $is_logged_in ? 'buy_now.php?pid=' . urlencode($product_token) : 'login.php'; ?>"
                                           class="block w-full px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition font-medium text-center text-sm">
                                            Buy Now
                                        </a>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="bg-white rounded-lg shadow-lg p-12 text-center">
                <p class="text-2xl text-gray-600 mb-6">No products found for "<strong><?php echo htmlspecialchars($search_query); ?></strong>"</p>
                <a href="index.php#products" class="inline-block px-8 py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition font-semibold">
                    Browse All Products
                </a>
            </div>
        <?php } ?>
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
