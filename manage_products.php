<?php
require 'connection.php';
session_start();
if (!isset( $_SESSION['is_logged_in']) == true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: user_dashboard.php");
    exit;
}

$message = '';
$messagetype = '';

// Add stock_disabled_at column if it doesn't exist
$stock_disabled_at_check = mysqli_query($conn, "SHOW COLUMNS FROM products LIKE 'stock_disabled_at'");
if ($stock_disabled_at_check && mysqli_num_rows($stock_disabled_at_check) === 0) {
    mysqli_query($conn, "ALTER TABLE products ADD COLUMN stock_disabled_at TIMESTAMP NULL");
}

// Handle stock toggle
if (isset($_GET['toggle_stock'])) {
    $product_id = (int)$_GET['toggle_stock'];
    if ($product_id > 0) {
        $check_stmt = mysqli_prepare($conn, "SELECT stock, stock_disabled_at FROM products WHERE id = ?");
        mysqli_stmt_bind_param($check_stmt, 'i', $product_id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $product = mysqli_fetch_assoc($check_result);
        mysqli_stmt_close($check_stmt);

        if ($product) {
            $current_stock = (int)$product['stock'];
            $is_enabled = $current_stock > 0;
            
            if ($is_enabled) {
                // Turn OFF - set stock to 0 and record disabled time
                $disabled_at = date('Y-m-d H:i:s');
                $update_stmt = mysqli_prepare($conn, "UPDATE products SET stock = 0, stock_disabled_at = ? WHERE id = ?");
                mysqli_stmt_bind_param($update_stmt, 'si', $disabled_at, $product_id);
                if (mysqli_stmt_execute($update_stmt)) {
                    $message = 'Product marked as out of stock.';
                    $messagetype = 'success';
                }
                mysqli_stmt_close($update_stmt);
            } else {
                // Turn ON - set stock to 1 and clear disabled time
                $update_stmt = mysqli_prepare($conn, "UPDATE products SET stock = 1, stock_disabled_at = NULL WHERE id = ?");
                mysqli_stmt_bind_param($update_stmt, 'i', $product_id);
                if (mysqli_stmt_execute($update_stmt)) {
                    $message = 'Product marked as in stock.';
                    $messagetype = 'success';
                }
                mysqli_stmt_close($update_stmt);
            }
        }
    }
    header("Location: manage_products.php");
    exit;
}

$sql = "SELECT id, image, product_name, price, description, stock, stock_disabled_at FROM products";
$result = mysqli_query($conn, $sql);


?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Page</title>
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
            <?php include 'frontend/navbar_admin.php'; ?>
        </div>
        <div class="w-full lg:w-4/5 mt-2">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold">Product management</h1>
                <a href="add_products.php" class="bg-blue-500 text-white px-3 py-1 rounded-md">Add Product</a>
            </div>
            <p>Welcome to the product management page. Here you can  view, add, edit, and delete products.</p>
           
            <?php if (!empty($message)) { ?>
                <div class="mt-3 mb-3 p-2 rounded-md <?php echo $messagetype === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php } ?>

            <!-- Look order -->
             <div class="mt-6 overflow-x-auto">
                
             <table class="min-w-full bg-white border border-gray-300">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="text-left p-3 border border-gray-300">Product ID</th>
                        <th class="text-left p-3 border border-gray-300">Image</th> 
                        <th class="text-left p-3 border border-gray-300">Product Name</th>
                        <th class="text-left p-3 border border-gray-300">Price</th>
                        <th class="text-left p-3 border border-gray-300">Stock</th>
                        <th class="text-left p-3 border border-gray-300">Description</th>
                        <th class="text-left p-3 border border-gray-300">Actions</th>
                      </tr>
                </thead>
                <tbody>
                    <?php while($product = mysqli_fetch_assoc($result)) { 
                        $is_in_stock = (int)$product['stock'] > 0;
                        $row_class = $is_in_stock ? 'bg-green-50 hover:bg-green-100' : 'bg-red-50 hover:bg-red-100';
                    ?>
                        <tr class="<?php echo $row_class; ?>">
                            <td class="p-3 border"><?php echo $product['id']; ?></td>
                            <td class="p-3 border"><img src="upload/product/<?php echo $product['image']; ?>" alt="<?php echo $product['product_name']; ?>" class="w-16 h-16 object-cover"></td>
                            <td class="p-3 border"><?php echo $product['product_name']; ?></td>
                            <td class="p-3 border">Rs.<?php echo number_format($product['price'], 2); ?></td>
                            <td class="p-3 border text-center">
                                <div class="flex flex-col gap-2 items-center">
                                    <a href="manage_products.php?toggle_stock=<?php echo $product['id']; ?>" class="inline-block px-4 py-2 rounded-md text-white font-semibold <?php echo $is_in_stock ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700'; ?>">
                                        <?php echo $is_in_stock ? '✓ ON' : '✗ OFF'; ?>
                                    </a>
                                    <?php if (!$is_in_stock && !empty($product['stock_disabled_at'])) { ?>
                                        <span class="text-xs text-red-700 font-semibold">Disabled:<br><?php echo date('M d, Y H:i', strtotime($product['stock_disabled_at'])); ?></span>
                                    <?php } ?>
                                </div>
                            </td>
                            <td class="p-3 border"><?php echo substr($product['description'], 0, 50); ?><?php echo strlen($product['description']) > 50 ? '...' : ''; ?></td>
                            <td class="p-3 border">
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="bg-blue-500 text-white px-3 py-1 rounded-md text-center text-sm">Edit</a>
                                    <a href="delete_product.php?id=<?php echo $product['id']; ?>" class="bg-red-500 text-white px-3 py-1 rounded-md text-center text-sm">Delete</a>
                                </div>
                            </td>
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
                        
                


