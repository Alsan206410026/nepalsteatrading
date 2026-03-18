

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
    <div class="w-full p-6 flex items-start gap-6">
        <div class="w-1/5 h-screen bg-blue-900 p-4 rounded-md">
            <?php include 'frontend/navbar_user.php'; ?>
        </div>
        <div class="w-4/5 mt-2">
            <h1 class="text-2xl font-bold">View Products</h1>
            <?php if (!empty($message)) { ?>
                <div class="mt-3 mb-3 p-2 rounded-md bg-green-100 text-green-700">
                    <?php echo $message; ?>
                </div>
            <?php } ?>
             <div class="mt-6 grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($products as $product) { ?>
                    <div class="bg-white p-4 border border-gray-300 rounded-md shadow-md">
                      
                      <div>
                          <img src="upload/product/<?php echo $product['image']; ?>" alt="<?php echo $product['product_name']; ?>" class="w-full relative h-auto object-cover mb-4 rounded-md">  
                          <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="bg-blue-500 text-white px-3 py-1 rounded-md">View Details</a>
                      </div>
                      
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-lg font-semibold mb-2"><?php echo $product['product_name']; ?></h2>
                                <p class="text-gray-700 mb-2">Rs.<?php echo number_format($product['price'], 2); ?></p>
                            </div>

                            <div>
                                <a href="view_products.php?add_to_cart=<?php echo $product['id']; ?>" class="bg-blue-500 text-white px-3 py-1 rounded-md">Add to Cart</a>
                                <a href="buy_now.php?id=<?php echo $product['id']; ?>" class="bg-green-500 text-white px-3 py-1 rounded-md">Buy Now</a>
                            </div>

                        </div>   
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>