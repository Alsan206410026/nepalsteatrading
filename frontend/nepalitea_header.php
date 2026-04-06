<?php
$header_is_home = isset($header_is_home) ? (bool)$header_is_home : false;
$is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$dashboard_href = $is_admin ? 'admin_dashboard.php' : 'user_dashboard.php';

$home_href = $header_is_home ? '#home' : 'index.php#home';
$about_href = $header_is_home ? '#aboutpage' : 'index.php#aboutpage';
$products_href = $header_is_home ? '#products' : 'index.php#products';
$contact_href = $header_is_home ? '#contactpage' : 'index.php#contactpage';
?>

<header class="sticky top-0 z-50 h-20 lg:h-24 overflow-hidden flex items-center justify-between px-4 lg:px-8 bg-white/90 backdrop-blur-md shadow-md border-b-4 border-emerald-600">
    <div class="flex h-full items-center gap-4 overflow-hidden">
        <a href="index.php" class="flex h-full items-center overflow-hidden rounded-md">
            <img src="photo/logo/logoo.png" alt="Nepal's Tea Trading" class="h-28 lg:h-32 w-auto object-contain">
        </a>
    </div>

    <nav class="hidden lg:flex gap-8 text-base font-medium">
        <a href="<?php echo $home_href; ?>" class="text-amber-900 hover:text-emerald-700 transition">Home</a>
        <a href="<?php echo $about_href; ?>" class="text-amber-900 hover:text-emerald-700 transition">About Us</a>
        <a href="<?php echo $products_href; ?>" class="text-amber-900 hover:text-emerald-700 transition">Products</a>
        <a href="<?php echo $contact_href; ?>" class="text-amber-900 hover:text-emerald-700 transition">Contact</a>
    </nav>

    <div class="flex items-center gap-3 lg:gap-4">
        <!-- <button class="text-xl" onclick="toggleDarkMode()">🌙</button> -->
        <form class="hidden lg:flex" role="search" action="product_search.php" method="GET">
            <input type="text" name="search" placeholder="🔍 Search products..." autocomplete="off"
                class="px-3 py-2 rounded-lg border border-emerald-300 border-b-2 border-b-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </form>
        <?php if ($is_logged_in) { ?>
            <a href="<?php echo $dashboard_href; ?>" class="hidden lg:inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-semibold">Dashboard</a>
            <a href="logout.php" class="hidden lg:inline-block px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-semibold">Logout</a>
        <?php } else { ?>
            <a href="login.php" class="hidden lg:inline-block px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition font-semibold">Login</a>
            <a href="register.php" class="hidden lg:inline-block px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 transition font-semibold">Register</a>
        <?php } ?>
        <button id="menu-toggle" class="lg:hidden text-2xl text-gray-700" aria-label="Open menu">☰</button>
    </div>
</header>

<div id="menu-overlay" class="hidden fixed inset-0 bg-black/50 z-40 lg:hidden"></div>

<aside id="mobile-menu" class="fixed top-0 right-0 z-50 h-full w-80 max-w-[88%] bg-white shadow-2xl transform translate-x-full transition-transform duration-300 lg:hidden">
    <div class="flex items-center justify-between p-4 border-b border-gray-200">
        <h3 class="text-lg font-bold text-emerald-800">Menu</h3>
        <button id="menu-close" class="text-2xl text-gray-700" aria-label="Close menu">×</button>
    </div>
    <div class="p-4 space-y-3">
        <form role="search" action="product_search.php" method="GET" class="mb-4">
            <input type="text" name="search" placeholder="Search products..." autocomplete="off" class="w-full px-3 py-2 rounded-lg border border-emerald-300 border-b-2 border-b-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </form>
        <a href="<?php echo $home_href; ?>" class="block px-3 py-2 rounded-lg hover:bg-emerald-50 text-emerald-900 font-medium">Home</a>
        <a href="<?php echo $about_href; ?>" class="block px-3 py-2 rounded-lg hover:bg-emerald-50 text-emerald-900 font-medium">About Us</a>
        <a href="<?php echo $products_href; ?>" class="block px-3 py-2 rounded-lg hover:bg-emerald-50 text-emerald-900 font-medium">Products</a>
        <a href="<?php echo $contact_href; ?>" class="block px-3 py-2 rounded-lg hover:bg-emerald-50 text-emerald-900 font-medium">Contact</a>
        <?php if ($is_logged_in) { ?>
            <a href="<?php echo $dashboard_href; ?>" class="block mt-4 px-4 py-2 rounded-lg text-center bg-blue-600 text-white hover:bg-blue-700 font-semibold">Go to Dashboard</a>
            <a href="logout.php" class="block px-4 py-2 rounded-lg text-center bg-red-600 text-white hover:bg-red-700 font-semibold">Logout</a>
        <?php } else { ?>
            <a href="login.php" class="block mt-4 px-4 py-2 rounded-lg text-center bg-emerald-600 text-white hover:bg-emerald-700 font-semibold">Login</a>
            <a href="register.php" class="block px-4 py-2 rounded-lg text-center bg-amber-600 text-white hover:bg-amber-700 font-semibold">Register</a>
        <?php } ?>
    </div>
</aside>
