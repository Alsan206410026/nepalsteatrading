<?php
require 'connection.php';
session_start();

$is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$current_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

function encodeProductToken($product_id, $user_id) {
    $raw = ((int)$product_id * 89) + ((int)$user_id * 11) + 5;
    return strtoupper(base_convert((string)$raw, 10, 36));
}

// Fetch all products from database
$sql = "SELECT id, image, product_name, price, price_unit, custom_unit, stock FROM products ORDER BY id ASC";
$result = mysqli_query($conn, $sql);
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nepal's Tea Trading</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-white text-gray-900">
    <?php $header_is_home = true; include 'frontend/nepalitea_header.php'; ?>

    <!-- Hero Section -->
    <section id="home" class="relative w-full min-h-screen overflow-hidden bg-cover bg-center bg-no-repeat" style="background-image: linear-gradient(120deg, rgba(6, 78, 59, 0.88), rgba(21, 128, 61, 0.72), rgba(146, 64, 14, 0.68)), radial-gradient(circle at 20% 20%, rgba(255, 255, 255, 0.12), transparent 35%), radial-gradient(circle at 80% 80%, rgba(16, 185, 129, 0.24), transparent 45%), url('photo/background/kanyam.jpg');">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_15%_20%,rgba(255,255,255,0.18),transparent_40%),radial-gradient(circle_at_85%_30%,rgba(255,220,160,0.24),transparent_45%),radial-gradient(circle_at_50%_80%,rgba(16,185,129,0.2),transparent_45%)]"></div>
        <div class="pointer-events-none absolute -left-28 top-24 h-72 w-72 rounded-full bg-emerald-300/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-24 bottom-10 h-80 w-80 rounded-full bg-amber-200/20 blur-3xl"></div>

        <!-- Hero Content -->
        <main class="relative z-20 flex items-center justify-center min-h-[calc(100vh-120px)] px-4 py-10">
            <div class="text-center max-w-3xl rounded-2xl border border-white/30 bg-black/45 backdrop-blur-sm px-6 py-8 md:px-10 md:py-12 shadow-2xl">
                <h1 class="text-4xl md:text-6xl font-bold text-white mb-4 drop-shadow-lg animate-bounce">Welcome to Nepal's Tea Trading</h1>
                <p class="text-lg md:text-xl text-white/95 mb-8 drop-shadow-md">From the heart of Ilam to your cup - authentic, herbal, and handcrafted teas and more.</p>
                <a href="#products" class="inline-block px-8 py-3 bg-amber-300 text-emerald-900 rounded-lg hover:bg-amber-200 transition font-semibold shadow-lg hover:shadow-xl">Explore Products</a>
            </div>
        </main>
    </section>

    <!-- About Section -->
    <section id="aboutpage" class="py-16 md:py-24 px-4 md:px-8 bg-white">
        <div class="max-w-7xl mx-auto">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <!-- Left: Text Content -->
                <div class="text-center md:text-left">
                    <h2 class="text-3xl md:text-4xl font-bold text-amber-900 mb-4">About Us</h2>
                    <h3 class="text-2xl md:text-3xl font-bold text-emerald-700 mb-6">Crafted by Nature,<br>Perfected by Tradition</h3>
                    <p class="text-gray-700 text-lg leading-relaxed mb-8">
                        From Ilam's organic farms to your cup, our teas are a testament to Nepal's purest flavors — grown amidst serene landscapes, steeped in rich heritage.
                    </p>
                    <a href="view_more.php" class="inline-block px-8 py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition font-semibold">Explore More About Us</a>
                </div>
                <!-- Right: Image -->
                <div class="flex justify-center">
                    <img src="photo/product/blacktea.jpeg" alt="Tea Pouring in Mountains" class="w-full h-auto rounded-lg shadow-lg">
                </div>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section id="products" class="py-16 md:py-24 px-4 md:px-8 bg-gray-50">
        <div class="max-w-7xl mx-auto">
            <h2 class="text-3xl md:text-4xl font-bold text-center text-amber-900 mb-12">Product Gallery</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($products as $product) {
                    $is_out_of_stock = (int)$product['stock'] <= 0;
                    $unit_text = trim($product['price_unit'] ?? '');
                    $product_token = encodeProductToken((int)$product['id'], $current_user_id);
                    if ($unit_text === 'custom') {
                        $unit_text = trim($product['custom_unit'] ?? '');
                    }
                ?>
                    <div class="bg-white rounded-lg shadow-lg hover:shadow-xl transition transform hover:scale-105 overflow-hidden">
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
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contactpage" class="py-16 md:py-24 px-4 md:px-8 bg-white">
        <div class="max-w-7xl mx-auto">
            <h2 class="text-3xl md:text-4xl font-bold text-center text-amber-900 mb-4">Contact Us</h2>
            <p class="text-center text-gray-700 text-lg mb-12">Reach out through any of the ways below or send us a message directly.</p>

            <!-- Contact Boxes -->
            <div class="grid md:grid-cols-3 gap-8 mb-12">
                <!-- Call Us Box -->
                <a href="tel:+9779817077458" class="bg-gradient-to-br from-amber-50 to-amber-100 rounded-lg shadow-lg hover:shadow-xl transition p-8 text-center border-l-4 border-amber-500">
                    <h3 class="text-2xl font-bold text-amber-900 mb-3">📞 Call Us</h3>
                    <p class="text-gray-700 font-semibold">+977-9817077458</p>
                </a>

                <!-- Email Us Box -->
                <a href="mailto:nepalstea0@gmail.com" target="_blank" rel="noopener noreferrer" class="bg-gradient-to-br from-emerald-50 to-emerald-100 rounded-lg shadow-lg hover:shadow-xl transition p-8 text-center border-l-4 border-emerald-500">
                    <h3 class="text-2xl font-bold text-emerald-900 mb-3">📧 Email Us</h3>
                    <p class="text-gray-700 font-semibold">nepalstea0@gmail.com</p>
                </a>

                <!-- Location Box -->
                <a href="https://www.google.com/maps/place/Nepal's+Tea+Trading/@27.7289834,85.336165,17.85z/data=!4m6!3m5!1s0x39eb19835c1b9a6b:0x5aa553de090e4c2d!8m2!3d27.7280172!4d85.3371316!16s%2Fg%2F11s1t8yk05?entry=ttu&g_ep=EgoyMDI1MDYxNy4wIKXMDSoASAFQAw%3D%3D" target="_blank" class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-lg shadow-lg hover:shadow-xl transition p-8 text-center border-l-4 border-blue-500">
                    <h3 class="text-2xl font-bold text-blue-900 mb-3">📍 Our Location</h3>
                    <p class="text-gray-700 font-semibold">Chandol, Kathmandu, Nepal</p>
                </a>
            </div>

            <!-- Contact Form -->
            <form class="max-w-2xl mx-auto bg-gray-50 rounded-lg shadow-lg p-8" method="POST" action="contact_send.php" target="_blank">
                <div class="mb-6">
                    <input type="text" name="name" placeholder="Your Full Name" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                </div>
                <div class="mb-6">
                    <input type="email" name="email" placeholder="Your Email Address" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                </div>
                <div class="mb-6">
                    <input type="text" name="address" placeholder="Your Address" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                </div>
                <div class="mb-6">
                    <textarea name="message" rows="5" placeholder="Your Message" required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent resize-none"></textarea>
                </div>
                <button type="submit" name="contact_submit" value="1" class="w-full px-6 py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition font-semibold text-lg">
                    Submit
                </button>
            </form>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12 px-4 md:px-8">
        <div class="max-w-7xl mx-auto text-center">
            <p class="mb-6 text-lg">&copy; 2025 Nepal's Tea Trading. All rights reserved.</p>
            <ul class="flex justify-center gap-8 mb-8 flex-wrap">
                <li><a href="#home" class="hover:text-emerald-400 transition font-semibold">Home</a></li>
                <li><a href="#products" class="hover:text-emerald-400 transition font-semibold">Products</a></li>
                <li><a href="#contactpage" class="hover:text-emerald-400 transition font-semibold">Contact</a></li>
            </ul>
            <div class="border-t border-gray-700 pt-6">
                <marquee behavior="scroll" direction="left" class="text-gray-400 text-sm">
                    Welcome! Login, register, and enjoy our full product catalog. Thank you for visiting!
                </marquee>
            </div>
        </div>
    </footer>

    <script src="nepalsteatrading.js"></script>
</body>
</html>
<?php mysqli_close($conn); ?>
