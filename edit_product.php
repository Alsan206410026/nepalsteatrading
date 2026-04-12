<?php
require 'connection.php';
session_start();
require_once 'auth_status_guard.php';
enforceActiveSession($conn);
if (!isset( $_SESSION['is_logged_in']) == true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: user_dashboard.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: manage_products.php");
    exit;
}

$product_id = $_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM products WHERE id = $product_id");
$product = mysqli_fetch_assoc($result);
$oldimage = $product['image'];
$newimage = $oldimage;
$selected_price_unit = trim($product['price_unit'] ?? '');
if ($selected_price_unit === 'custom') {
    $selected_price_unit = trim($product['custom_unit'] ?? '');
}

if(isset($_POST['edit_product'])){

    $product_name= trim($_POST['product_name']);
    $product_slug= trim($_POST['product_slug']);
    $price= trim($_POST['price']);
    $price_unit = isset($_POST['price_unit']) ? trim($_POST['price_unit']) : '';
    $description= trim($_POST['description']);
    $stock= trim($_POST['stock']);

    if(empty($product_name) || empty($product_slug) || empty($price) || empty($description) || empty($stock) || empty($price_unit)){
        $message = "All fields are required.";
        $messagetype = "error";
    } 
    else {

        // Check if new image uploaded
        if ($_FILES['image']['error'] != 4) {

            $max_file_size = 2 * 1024 * 1024;

            if ($_FILES['image']['size'] > $max_file_size) {
                $message = "Image size should not exceed 2MB.";
                $messagetype = "error";
            } else {

                $newimage = time() . '_' . basename($_FILES['image']['name']);
                $target_dir = "upload/product/";
                $target_file = $target_dir . $newimage;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {

                    if (file_exists($target_dir . $oldimage)) {
                        unlink($target_dir . $oldimage);
                    }

                } else {
                    $message = "Error uploading image.";
                    $messagetype = "error";
                }
            }
        }

        $newimage_safe = mysqli_real_escape_string($conn, $newimage);
        $product_name_safe = mysqli_real_escape_string($conn, $product_name);
        $price_safe = mysqli_real_escape_string($conn, $price);
        $price_unit_safe = mysqli_real_escape_string($conn, $price_unit);
        $product_slug_safe = mysqli_real_escape_string($conn, $product_slug);
        $description_safe = mysqli_real_escape_string($conn, $description);
        $stock_safe = (int)$stock;
        $product_id_safe = mysqli_real_escape_string($conn, $product_id);

        $update_query = "UPDATE products SET image='$newimage_safe', product_name='$product_name_safe', 
        price='$price_safe', price_unit='$price_unit_safe', custom_unit='', slug='$product_slug_safe', description='$description_safe', stock='$stock_safe' 
        WHERE id='$product_id_safe'";

        if (mysqli_query($conn, $update_query)) {
            $message = "Product updated successfully";
            $messagetype = "success";
            $selected_price_unit = $price_unit;
            $product['price_unit'] = $price_unit;
            $product['custom_unit'] = '';
            $product['price'] = $price;
        } else {
            $message = "Update failed: " . mysqli_error($conn);
            $messagetype = "error";
        }
    }
}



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
    <div id="mobileOverlay" class="hidden fixed inset-0 bg-black/40 z-40 lg:hidden"></div>
    <div id="sideNav" class="fixed top-0 left-0 h-screen w-72 bg-blue-900 p-4 overflow-y-auto z-50 transform -translate-x-full transition-transform duration-300 lg:translate-x-0">
        <?php include 'frontend/navbar_admin.php'; ?>
        <div class="mt-4 pt-3 border-t border-blue-700 lg:hidden">
            <button id="closeSidebar" type="button" class="w-full bg-white text-blue-900 font-semibold text-center px-3 py-1 rounded-md">Close</button>
        </div>
    </div>
    
    <div class="lg:hidden p-4 pb-0">
        <button id="menuToggle" type="button" class="inline-flex items-center gap-2 bg-blue-900 text-white px-4 py-2 rounded-md shadow">
            <span class="text-lg leading-none">&#9776;</span>
            <span>Menu</span>
        </button>
    </div>
    
    <div class="lg:ml-72 w-full lg:w-[calc(100%-18rem)] p-4 md:p-6 flex flex-col">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold">Product management</h1>
                <a href="manage_products.php" class="bg-blue-500 text-white px-3 py-1 rounded-md">Manage Products</a>
            </div>
            <p>Welcome to the product management page. Here you can  view, add, edit, and delete products.</p>
           
            <?php if (!empty($message)) { ?>
                <div class="mt-3 mb-3 p-2 rounded-md <?php echo $messagetype === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php } ?>

            <!-- Look order -->
             <div class="mt-6 overflow-x-auto">
             <form  method="POST" enctype="multipart/form-data" class="bg-white p-6 border border-gray-300 rounded-md shadow-md">
                    <div class="mb-4">
                        <label for="name" class="block text-gray-700 font-bold mb-2">Product Name:</label>
                        <input type="text" id="name" name="product_name" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($product['product_name']); ?>" required>
                    </div>  

                    <div class="mb-4">
                        <label for="slugname" class="block text-gray-700 font-bold mb-2">Product Slug:</label>
                        <input type="text" id="slugname" name="product_slug" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($product['slug']); ?>" required>
                    </div>  

                    <div class="mb-4">
                        <label for="price" class="block text-gray-700 font-bold mb-2">Price:</label>    
                        <input type="number" id="price" name="price" class="w-full px-3 py-2 border border-gray-300 rounded-md" step="0.01" min="0" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                    </div>
                    <div class="mb-4">
                        <label for="price_unit" class="block text-gray-700 font-bold mb-2">Price Unit:</label>
                        <input type="text" id="price_unit" name="price_unit" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($selected_price_unit); ?>" placeholder="per kg, per packet, per piece, per 100 gm" required>
                    </div>
                    <div class="mb-4">
                        <label for="description" class="block text-gray-700 font-bold mb-2">Description:</label>
                        <textarea id="description" name="description" class="w-full px-3 py-2 border border-gray-300 rounded-md" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label for="stock" class="block text-gray-700 font-bold mb-2">Stock Quantity:</label>
                        <input type="number" id="stock" name="stock" class="w-full px-3 py-2 border border-gray-300 rounded-md" step="1" min="0" value="<?php echo htmlspecialchars($product['stock'] ?? 0); ?>" required>
                    </div>
                    <div class="mb-4">
                        <label for="image" class="block text-gray-700 font-bold mb-2">Image:</label>
                        <input type="file" id="image" name="image" class="w-full px-3 py-2 border border-gray-300 rounded-md" accept="image/*" >
                    </div>
                    <button type="submit" name="edit_product" class="bg-blue-500 text-white px-4 py-2 rounded-md">Edit Product</button>

                </form>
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

(function () {
    const name = document.getElementById('name');
    const slugName = document.getElementById('slugname');

    if (!name || !slugName) return;

    const makeSlug = (value) => {
        return value
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    };

    name.addEventListener('input', () => {
        const slug = makeSlug(name.value);

        if (slugName.tagName === 'INPUT' || slugName.tagName === 'TEXTAREA') {
            slugName.value = slug;
        } else {
            slugName.innerText = slug;
        }
    });
})();
</script>
</body>
</html>
                        
                


