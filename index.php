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

$dailyTeaPicks = [
    ['title' => 'Highland Black Tea', 'desc' => 'Bold aroma and smooth finish for a strong classic cup.'],
    ['title' => 'Mountain Green Tea', 'desc' => 'Light, fresh taste with a clean and calming profile.'],
    ['title' => 'Chamomile Tea', 'desc' => 'Soft floral notes for a gentle and relaxing tea time.'],
    ['title' => 'Oolong Tea', 'desc' => 'Balanced character with layered aroma and mellow depth.'],
    ['title' => 'White Tea', 'desc' => 'Delicate flavor and subtle sweetness from tender leaves.'],
    ['title' => 'Golden Tea', 'desc' => 'Bright cup with warm body and uplifting weekend flavor.'],
    ['title' => 'Orthodox Tea', 'desc' => 'Handcrafted style with rich fragrance and true tea character.'],
];
$todayPickIndex = (int)date('z') % count($dailyTeaPicks);
$todayPick = $dailyTeaPicks[$todayPickIndex];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nepal's Tea Trading</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        :root {
            --hero-display: 'Playfair Display', serif;
            --hero-body: 'Manrope', sans-serif;
        }

        body {
            font-family: var(--hero-body);
        }

        .hero-title {
            font-family: var(--hero-display);
        }

        @keyframes heroFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }

        .hero-float {
            animation: heroFloat 5s ease-in-out infinite;
        }

        .hero-home {
            background-image: linear-gradient(114deg, rgba(5, 46, 22, 0.88) 0%, rgba(6, 78, 59, 0.79) 42%, rgba(120, 53, 15, 0.72) 100%), url('photo/background/teagarden.jpg');
        }

        @media (max-width: 768px) {
            .hero-home {
                background-image: linear-gradient(114deg, rgba(5, 46, 22, 0.88) 0%, rgba(6, 78, 59, 0.79) 42%, rgba(120, 53, 15, 0.72) 100%), url('photo/background/mobilepanitar.jpg');
            }
        }
    </style>
</head>

<body class="bg-white text-gray-900">
    <?php $header_is_home = true; include 'frontend/nepalitea_header.php'; ?>

    <!-- Hero Section -->
    <section id="home" class="hero-home relative isolate w-full min-h-screen overflow-hidden bg-cover bg-center bg-no-repeat">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_16%_18%,rgba(255,239,213,0.28),transparent_40%),radial-gradient(circle_at_84%_22%,rgba(110,231,183,0.22),transparent_42%),radial-gradient(circle_at_42%_85%,rgba(252,211,77,0.18),transparent_46%)]"></div>
        <div class="pointer-events-none absolute -left-20 top-20 h-72 w-72 rounded-full bg-emerald-100/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-20 bottom-12 h-72 w-72 rounded-full bg-amber-100/25 blur-3xl"></div>

        <main class="relative z-20 mx-auto flex min-h-[calc(100vh-88px)] w-full max-w-7xl items-center px-4 py-10 sm:px-6 lg:px-10 lg:py-16">
            <div class="grid w-full items-center gap-10 lg:grid-cols-[1.15fr_0.85fr]">
                <div class="text-white">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/40 bg-white/10 px-4 py-2 text-sm font-semibold tracking-wide backdrop-blur-sm">
                        <span class="inline-block h-2 w-2 rounded-full bg-amber-300"></span>
                        Premium tea directly from Nepalese farms
                    </span>

                    <h1 class="hero-title mt-6 text-4xl font-bold leading-tight sm:text-5xl lg:text-6xl xl:text-7xl">
                        Brew Calm.
                        <span class="block text-amber-200">Taste The Himalayan Leaf.</span>
                    </h1>

                    <p class="mt-6 max-w-2xl text-base text-white/90 sm:text-lg lg:text-xl">
                        Handpicked from Ilam and curated for pure aroma, deep flavor, and everyday wellness. Start with signature classics or explore rare seasonal picks.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="#products" class="inline-flex items-center rounded-xl bg-amber-300 px-6 py-3 text-sm font-extrabold text-emerald-950 shadow-lg transition hover:bg-amber-200 sm:text-base">
                            Shop Featured Teas
                        </a>
                        <a href="#aboutpage" class="inline-flex items-center rounded-xl border border-white/45 bg-white/10 px-6 py-3 text-sm font-bold text-white backdrop-blur-sm transition hover:bg-white/20 sm:text-base">
                            Our Story
                        </a>
                    </div>

                    <div class="mt-8 grid max-w-xl grid-cols-1 gap-3 text-sm text-white/90 sm:grid-cols-3 sm:text-base">
                        <div class="rounded-xl border border-white/25 bg-black/20 px-4 py-3 backdrop-blur-sm">
                            <p class="text-2xl font-extrabold text-amber-200">100%</p>
                            <p>Natural Leaf</p>
                        </div>
                        <div class="rounded-xl border border-white/25 bg-black/20 px-4 py-3 backdrop-blur-sm">
                            <p class="text-2xl font-extrabold text-amber-200">Panitar</p>
                            <p>Tea Origin</p>
                        </div>
                        <div class="rounded-xl border border-white/25 bg-black/20 px-4 py-3 backdrop-blur-sm">
                            <p class="text-2xl font-extrabold text-amber-200">Fresh</p>
                            <p>Farm Supply</p>
                        </div>
                    </div>
                </div>

                <div class="hero-float relative mx-auto w-full max-w-md lg:max-w-none">
                    <div class="rounded-3xl border border-white/30 bg-white/10 p-4 shadow-2xl backdrop-blur-md sm:p-5">
                        <img src="photo/background/mobilepanitar.jpg" alt="Panitar Tea Garden" class="w-full h-auto rounded-2xl object-contain">
                        <div class="mt-4 rounded-2xl border border-white/25 bg-black/25 p-4 text-white">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-amber-200">Today’s Pick</p>
                            <h3 class="hero-title mt-1 text-2xl font-bold"><?php echo htmlspecialchars($todayPick['title']); ?></h3>
                            <p class="mt-2 text-sm text-white/85"><?php echo htmlspecialchars($todayPick['desc']); ?></p>
                            <p class="mt-2 text-xs font-semibold uppercase tracking-[0.14em] text-amber-100/90">Panitar tea gardens</p>
                        </div>
                    </div>
                </div>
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
