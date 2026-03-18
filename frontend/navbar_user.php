<?php
if (!isset( $_SESSION['is_logged_in']) == true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'user') {
    header("Location: admin_dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nav-Bar</title>
</head>
<body>
    <div class=" text-white p-6">
        <h1 class="text-3xl font-bold mb-4">User Dashboard</h1>
        <nav>
            <ul class="flex flex-col gap-3 mt-4 list-none">
                <li class="bg-blue-700 hover:bg-blue-600 rounded-lg p-3 transition"><a href="user_dashboard.php" class="text-white font-semibold">Dashboard</a></li>
                <li class="bg-blue-700 hover:bg-blue-600 rounded-lg p-3 transition"><a href="view_products.php" class="text-white font-semibold">View Products</a></li>
                 <li class="bg-blue-700 hover:bg-blue-600 rounded-lg p-3 transition"><a href="view_orders.php" class="text-white font-semibold">View Orders</a></li>
                 <li class="bg-blue-700 hover:bg-blue-600 rounded-lg p-3 transition"><a href="cart.php" class="text-white font-semibold">Cart</a></li>
                <li class="bg-red-600 hover:bg-red-700 rounded-lg p-3 transition"><a href="logout.php" class="text-white font-semibold">Logout</a></li>
            </ul>
        </nav>
    </div>

</body>
</html>