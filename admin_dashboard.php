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
$messagetype = 'error';

$result = mysqli_query($conn, "SELECT id, CONCAT(first_name, ' ', last_name) AS full_name, email, role, status FROM users");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$orders_result = mysqli_query($conn, "
    SELECT 
        o.id AS order_id,
        p.product_name,
        p.image,
        o.unit_price,
        o.quantity,
        o.total_price,
        u.id AS user_id,
        CONCAT(u.first_name, ' ', u.last_name) AS person_name,
        u.email,
        u.phone
    FROM orders o
    INNER JOIN products p ON p.id = o.product_id
    INNER JOIN users u ON u.id = o.user_id
    ORDER BY o.id DESC
");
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
            <div class="mt-8 overflow-x-auto">
                <h2 class="text-xl font-bold mb-3">Ordered Products</h2>
                <table class="min-w-full bg-white border border-gray-300">
                    <thead>
                        <tr class="bg-gray-200">
                            <th class="text-left p-3 border border-gray-300">Order ID</th>
                            <th class="text-left p-3 border border-gray-300">Product Name</th>
                            <th class="text-left p-3 border border-gray-300">Product Price</th>
                            <th class="text-left p-3 border border-gray-300">Product Image</th>
                             <th class="text-left p-3 border border-gray-300">Person Name</th>
                            <th class="text-left p-3 border border-gray-300">Person ID</th>
                            <th class="text-left p-3 border border-gray-300">Person Email</th>
                            <th class="text-left p-3 border border-gray-300">Person Phone</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders_result && mysqli_num_rows($orders_result) > 0) { ?>
                            <?php while ($order = mysqli_fetch_assoc($orders_result)) { ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="p-3 border border-gray-300"><?php echo $order['order_id']; ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['product_name']); ?></td>
                                    <td class="p-3 border border-gray-300">Rs.<?php echo number_format($order['unit_price'], 2); ?></td>
                                    <td class="p-3 border border-gray-300">
                                        <img src="upload/product/<?php echo $order['image']; ?>" alt="<?php echo htmlspecialchars($order['product_name']); ?>" class="w-14 h-14 object-cover rounded-md">
                                    </td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['person_name']); ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo $order['user_id']; ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['email']); ?></td>
                                    <td class="p-3 border border-gray-300"><?php echo htmlspecialchars($order['phone']); ?></td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr>
                                <td colspan="8" class="p-3 border border-gray-300 text-center text-gray-500">No orders yet.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>