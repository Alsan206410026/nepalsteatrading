

<?php
require 'connection.php';
session_start();
$message = '';

if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'user') {
    header("Location: admin_dashboard.php");
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['add_to_cart'])) {
    $product_id = (int)$_GET['add_to_cart'];
    if ($product_id > 0) {
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] += 1;
        } else {
            $_SESSION['cart'][$product_id] = 1;
        }
        $message = 'Product added to cart.';
    }
}

$sql = "SELECT * FROM products";
$result = mysqli_query($conn, $sql);
$products = mysqli_fetch_all($result, MYSQLI_ASSOC);

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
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
            <h1 class="text-2xl font-bold">View Products</h1>
            <?php if (!empty($message)) { ?>
                <div class="mt-3 mb-3 p-2 rounded-md bg-green-100 text-green-700">
                    <?php echo $message; ?>
                </div>
            <?php } ?>
             <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6">
                <?php foreach ($products as $product) { ?>
                    <div class="bg-white p-4 border border-gray-300 rounded-md shadow-md">
                      
                      <div>
                          <img src="upload/product/<?php echo $product['image']; ?>" alt="<?php echo $product['product_name']; ?>" class="w-full h-48 object-cover mb-4 rounded-md">  
                          <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="bg-blue-500 text-white px-3 py-1 rounded-md">View Details</a>
                      </div>
                      
                        <div class="mt-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold mb-2"><?php echo $product['product_name']; ?></h2>
                                <p class="text-gray-700 mb-2">Rs.<?php echo number_format($product['price'], 2); ?></p>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-2">
                                <a href="view_products.php?add_to_cart=<?php echo $product['id']; ?>" class="bg-blue-500 text-white px-3 py-1 rounded-md text-center">Add to Cart</a>
                                <a href="buy_now.php?id=<?php echo $product['id']; ?>" class="bg-green-500 text-white px-3 py-1 rounded-md text-center">Buy Now</a>
                            </div>

                        </div>   
                    </div>
                <?php } ?>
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


