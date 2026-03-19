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

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $product_id = (int)$_GET['id'];

    if ($product_id > 0 && isset($_SESSION['cart'][$product_id])) {
        if ($action === 'inc') {
            $_SESSION['cart'][$product_id] += 1;
        } elseif ($action === 'dec') {
            $_SESSION['cart'][$product_id] -= 1;
            if ($_SESSION['cart'][$product_id] <= 0) {
                unset($_SESSION['cart'][$product_id]);
            }
        } elseif ($action === 'remove') {
            unset($_SESSION['cart'][$product_id]);
        }
    }

    header('Location: cart.php');
    exit;
}

$cart_items = [];
$grand_total = 0;

if (!empty($_SESSION['cart'])) {
    $product_ids = array_keys($_SESSION['cart']);
    $safe_ids = array_map('intval', $product_ids);
    $ids_string = implode(',', $safe_ids);

    $sql = "SELECT id, product_name, price, price_unit, custom_unit FROM products WHERE id IN ($ids_string)";
    $result = mysqli_query($conn, $sql);
    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);

    foreach ($products as $product) {
        $qty = (int)$_SESSION['cart'][$product['id']];
        $item_total = (float)$product['price'] * $qty;
        $grand_total += $item_total;
        $unit_text = trim($product['price_unit'] ?? '');
        if ($unit_text === 'custom') {
            $unit_text = trim($product['custom_unit'] ?? '');
        }

        $cart_items[] = [
            'id' => $product['id'],
            'name' => $product['product_name'],
            'price' => (float)$product['price'],
            'unit_text' => $unit_text,
            'qty' => $qty,
            'total' => $item_total
        ];
    }
}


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
        <div id="sideNav" class="fixed top-0 left-0 z-50 h-full w-72 max-w-[85%] bg-blue-900 p-4 rounded-r-md transform -translate-x-full transition-transform duration-300 lg:sticky lg:top-4 lg:self-start lg:translate-x-0 lg:h-auto lg:w-1/5 lg:rounded-md">
            <div class="lg:hidden flex justify-end mb-3">
                <button id="closeSidebar" type="button" class="bg-white text-blue-900 px-3 py-1 rounded-md font-semibold">Close</button>
            </div>
            <?php include 'frontend/navbar_user.php'; ?>
        </div>
        <div class="w-full lg:w-4/5 p-2">
            <h1 class="text-2xl font-bold mb-4">Cart</h1>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white border border-gray-300 rounded-md shadow-md p-4">
                    <h2 class="text-lg font-semibold mb-4">Products</h2>

                    <?php if (empty($cart_items)) { ?>
                        <p class="text-gray-600">Your cart is empty.</p>
                    <?php } else { ?>
                        <div class="space-y-3">
                            <?php foreach ($cart_items as $item) { ?>
                                <div class="border border-gray-200 rounded-md p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div>
                                        <p class="font-semibold"><?php echo htmlspecialchars($item['name']); ?></p>
                                        <p class="text-gray-700">Rs.<?php echo number_format($item['price'], 2); ?><?php echo !empty($item['unit_text']) ? ' ' . htmlspecialchars($item['unit_text']) : ''; ?></p>
                                        <p class="text-sm text-gray-500">Subtotal: Rs.<?php echo number_format($item['total'], 2); ?></p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                                        <a class="px-2 py-1 bg-gray-200 rounded" href="cart.php?action=dec&id=<?php echo $item['id']; ?>">-</a>
                                        <span class="px-2"><?php echo $item['qty']; ?></span>
                                        <a class="px-2 py-1 bg-gray-200 rounded" href="cart.php?action=inc&id=<?php echo $item['id']; ?>">+</a>
                                        <a class="px-2 py-1 bg-red-500 text-white rounded text-center" href="cart.php?action=remove&id=<?php echo $item['id']; ?>">Remove</a>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>

                <div class="bg-white border border-gray-300 rounded-md shadow-md p-4 h-fit">
                    <h2 class="text-lg font-semibold mb-4">Total</h2>
                    <div class="flex items-center justify-between border-b pb-2 mb-2">
                        <span>Items</span>
                        <span><?php echo count($cart_items); ?></span>
                    </div>
                    <div class="flex items-center justify-between text-lg font-bold">
                        <span>Grand Total</span>
                        <span>Rs.<?php echo number_format($grand_total, 2); ?></span>
                    </div>
                    <div class="mt-4">
                        <?php if ($grand_total > 0) { ?>
                            <a href="buy_now.php?from=cart" class="w-full block text-center bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700">Buy Now</a>
                        <?php } else { ?>
                            <button type="button" class="w-full bg-gray-300 text-gray-500 px-4 py-2 rounded-md cursor-not-allowed" disabled>Buy Now</button>
                        <?php } ?>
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


