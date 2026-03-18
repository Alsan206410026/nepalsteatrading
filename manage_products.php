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

$sql = "SELECT id, image, product_name, price, description FROM products";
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
    <div class="w-full p-6 flex items-start gap-6">
        <div class="w-1/5 h-screen bg-blue-900 p-4 rounded-md">
            <?php include 'frontend/navbar_admin.php'; ?>
        </div>
        <div class="w-4/5 mt-2">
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
                        <th class="text-left p-3 border border-gray-300">Description</th>
                        <th class="text-left p-3 border border-gray-300">Slug</th>
                      </tr>
                </thead>
                <tbody>
                    <?php while($product = mysqli_fetch_assoc($result)) { ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-3 border"><?php echo $product['id']; ?></td>
                            <td class="p-3 border"><img src="upload/product/<?php echo $product['image']; ?>" alt="<?php echo $product['product_name']; ?>" class="w-16 h-16 object-cover"></td>
                            <td class="p-3 border"><?php echo $product['product_name']; ?></td>
                            <td class="p-3 border">Rs.<?php echo number_format($product['price'], 2); ?></td>
                            <td class="p-3 border"><?php echo $product['description']; ?></td>
                            <td class="p-3 border">
                                <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="bg-blue-500 text-white px-3 py-1 rounded-md">Edit</a>
                                <a href="delete_product.php?id=<?php echo $product['id']; ?>" class="bg-red-500 text-white px-3 py-1 rounded-md ml-2">Delete</a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</body>
</html>
                        
                