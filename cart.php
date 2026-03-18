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

    $sql = "SELECT id, product_name, price FROM products WHERE id IN ($ids_string)";
    $result = mysqli_query($conn, $sql);
    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);

    foreach ($products as $product) {
        $qty = (int)$_SESSION['cart'][$product['id']];
        $item_total = (float)$product['price'] * $qty;
        $grand_total += $item_total;

        $cart_items[] = [
            'id' => $product['id'],
            'name' => $product['product_name'],
            'price' => (float)$product['price'],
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
    <div class="w-full p-6 flex items-start gap-6">
        <div class="w-1/5 h-screen bg-blue-900 p-4 rounded-md">
            <?php include 'frontend/navbar_user.php'; ?>
        </div>
        <div class="w-4/5 p-2">
            <h1 class="text-2xl font-bold mb-4">Cart</h1>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white border border-gray-300 rounded-md shadow-md p-4">
                    <h2 class="text-lg font-semibold mb-4">Products</h2>

                    <?php if (empty($cart_items)) { ?>
                        <p class="text-gray-600">Your cart is empty.</p>
                    <?php } else { ?>
                        <div class="space-y-3">
                            <?php foreach ($cart_items as $item) { ?>
                                <div class="border border-gray-200 rounded-md p-3 flex items-center justify-between">
                                    <div>
                                        <p class="font-semibold"><?php echo htmlspecialchars($item['name']); ?></p>
                                        <p class="text-gray-700">Rs.<?php echo number_format($item['price'], 2); ?></p>
                                        <p class="text-sm text-gray-500">Subtotal: Rs.<?php echo number_format($item['total'], 2); ?></p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a class="px-2 py-1 bg-gray-200 rounded" href="cart.php?action=dec&id=<?php echo $item['id']; ?>">-</a>
                                        <span class="px-2"><?php echo $item['qty']; ?></span>
                                        <a class="px-2 py-1 bg-gray-200 rounded" href="cart.php?action=inc&id=<?php echo $item['id']; ?>">+</a>
                                        <a class="px-2 py-1 bg-red-500 text-white rounded" href="cart.php?action=remove&id=<?php echo $item['id']; ?>">Remove</a>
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
</body>
</html>
<?php mysqli_close($conn); ?>