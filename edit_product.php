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

if (!isset($_GET['id'])) {
    header("Location: manage_products.php");
    exit;
}

$product_id = $_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM products WHERE id = $product_id");
$product = mysqli_fetch_assoc($result);
$oldimage = $product['image'];
$newimage = $oldimage;

if(isset($_POST['edit_product'])){

    $product_name= trim($_POST['product_name']);
    $product_slug= trim($_POST['product_slug']);
    $price= trim($_POST['price']);
    $description= trim($_POST['description']);

    if(empty($product_name) || empty($product_slug) || empty($price) || empty($description)){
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

        // Update query

        $update_query = "UPDATE products 
        SET image='$newimage', product_name='$product_name',
        price='$price', slug='$product_slug', description='$description' 
        WHERE id=$product_id";

        if(mysqli_query($conn, $update_query)){
            $message = "Product updated successfully";
            $messagetype = "success";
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
    <div class="w-full p-6 flex items-start gap-6">
        <div class="w-1/5 h-screen bg-blue-900 p-4 rounded-md">
            <?php include 'frontend/navbar_admin.php'; ?>
        </div>
        <div class="w-4/5 mt-2">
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
                        <label for="product_name" class="block text-gray-700 font-bold mb-2">Product Name:</label>
                        <input type="text" id="product_name" name="product_name" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($product['product_name']); ?>" required>
                    </div>  

                    <div class="mb-4">
                        <label for="product_slug" class="block text-gray-700 font-bold mb-2">Product Slug:</label>
                        <input type="text" id="product_slug" name="product_slug" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($product['slug']); ?>" required>
                    </div>  

                    <div class="mb-4">
                        <label for="price" class="block text-gray-700 font-bold mb-2">Price:</label>    
                        <input type="number" id="price" name="price" class="w-full px-3 py-2 border border-gray-300 rounded-md" step="0.01" min="0" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                    </div>
                    <div class="mb-4">
                        <label for="description" class="block text-gray-700 font-bold mb-2">Description:</label>
                        <textarea id="description" name="description" class="w-full px-3 py-2 border border-gray-300 rounded-md" required><?php echo htmlspecialchars($product['description']); ?></textarea>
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
</body>
</html>
                        
                