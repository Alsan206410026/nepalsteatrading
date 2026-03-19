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

function decodeProductToken($token, $user_id) {
    if (!is_string($token) || $token === '') {
        return 0;
    }

    $raw = base_convert(strtolower($token), 36, 10);
    if (!is_numeric($raw)) {
        return 0;
    }

    $raw_int = (int)$raw;
    $candidate = $raw_int - (((int)$user_id * 11) + 5);
    if ($candidate <= 0 || ($candidate % 89) !== 0) {
        return 0;
    }

    return (int)($candidate / 89);
}

// All database tables are created automatically in connection.php

$user_id = (int)$_SESSION['user_id'];
$is_cart_order = isset($_GET['from']) && $_GET['from'] === 'cart';
$product_id = 0;
if (isset($_GET['pid'])) {
    $product_id = decodeProductToken($_GET['pid'], $user_id);
} elseif (isset($_GET['id'])) {
    // Legacy fallback for old links.
    $product_id = (int)$_GET['id'];
}
$message = '';
$messagetype = '';

$summary_items = [];
$summary_total = 0;

if ($is_cart_order) {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart']) || empty($_SESSION['cart'])) {
        header("Location: cart.php");
        exit;
    }

    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $ids_string = implode(',', $ids);
    $result = mysqli_query($conn, "SELECT id, product_name, price, price_unit, custom_unit, stock FROM products WHERE id IN ($ids_string)");
    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);

    // Check if any product is out of stock
    foreach ($products as $product) {
        if ((int)$product['stock'] <= 0) {
            $message = "Cannot buy! Product '{$product['product_name']}' is out of stock.";
            $messagetype = "error";
            header("Location: view_products.php?error=" . urlencode($message));
            exit;
        }
    }

    foreach ($products as $product) {
        $qty = (int)$_SESSION['cart'][$product['id']];
        $line_total = (float)$product['price'] * $qty;
        $summary_total += $line_total;
        $unit_text = trim($product['price_unit'] ?? '');
        if ($unit_text === 'custom') {
            $unit_text = trim($product['custom_unit'] ?? '');
        }
        $summary_items[] = [
            'id' => $product['id'],
            'name' => $product['product_name'],
            'price' => (float)$product['price'],
            'unit_text' => $unit_text,
            'qty' => $qty,
            'line_total' => $line_total
        ];
    }
} else {
    if ($product_id <= 0) {
        header("Location: view_products.php");
        exit;
    }

    $stmt = mysqli_prepare($conn, "SELECT id, product_name, price, price_unit, custom_unit, stock FROM products WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$product) {
        header("Location: view_products.php");
        exit;
    }

    // Check if product is out of stock
    if ((int)$product['stock'] <= 0) {
        header("Location: view_products.php?error=" . urlencode("Cannot buy! Product is out of stock."));
        exit;
    }

    $summary_items[] = [
        'id' => $product['id'],
        'name' => $product['product_name'],
        'price' => (float)$product['price'],
        'unit_text' => ($product['price_unit'] === 'custom' ? trim($product['custom_unit'] ?? '') : trim($product['price_unit'] ?? '')),
        'qty' => 1,
        'line_total' => (float)$product['price']
    ];
    $summary_total = (float)$product['price'];
}

if (isset($_POST['confirm'])) {
    if ($_POST['confirm'] === 'no') {
        if ($is_cart_order) {
            header("Location: cart.php");
        } else {
            header("Location: view_products.php");
        }
        exit;
    }

    if ($_POST['confirm'] === 'yes') {
        $insert_stmt = mysqli_prepare($conn, "INSERT INTO orders (user_id, product_id, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?)");

        if (!$insert_stmt) {
            $message = "Unable to place order right now.";
            $messagetype = "error";
        } else {
            $all_ok = true;
            foreach ($summary_items as $item) {
                $pid = (int)$item['id'];
                $qty = (int)$item['qty'];
                $unit_price = (float)$item['price'];
                $total_price = (float)$item['line_total'];

                mysqli_stmt_bind_param($insert_stmt, 'iiidd', $user_id, $pid, $qty, $unit_price, $total_price);
                if (!mysqli_stmt_execute($insert_stmt)) {
                    $all_ok = false;
                    break;
                }
            }
            mysqli_stmt_close($insert_stmt);

            if ($all_ok) {
                if ($is_cart_order) {
                    $_SESSION['cart'] = [];
                }
                $message = "Order placed successfully.";
                $messagetype = "success";
            } else {
                $message = "Some items could not be ordered. Please try again.";
                $messagetype = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy Now</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 min-h-screen p-4 sm:p-6">
    <div class="max-w-2xl mx-auto mt-4 sm:mt-10 bg-white border border-gray-300 rounded-md shadow-md p-4 sm:p-6">
        <h1 class="text-2xl font-bold mb-3">Confirm Purchase</h1>
        <p class="text-gray-700 mb-4">Do you really want to buy this product?</p>

        <?php if ($message !== '') { ?>
            <div class="mb-4 p-2 rounded-md <?php echo $messagetype === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                <?php echo $message; ?>
            </div>
        <?php } ?>

        <div class="border border-gray-200 rounded-md p-3 mb-4">
            <?php foreach ($summary_items as $item) { ?>
                <div class="flex items-center justify-between py-1">
                    <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['qty']; ?></span>
                    <span>Rs.<?php echo number_format($item['line_total'], 2); ?><?php echo !empty($item['unit_text']) ? ' ' . htmlspecialchars($item['unit_text']) : ''; ?></span>
                </div>
            <?php } ?>
            <div class="border-t mt-2 pt-2 flex items-center justify-between font-bold">
                <span>Total</span>
                <span>Rs.<?php echo number_format($summary_total, 2); ?></span>
            </div>
        </div>

        <?php if ($message !== 'Order placed successfully.') { ?>
            <form method="POST" class="flex gap-3">
                <button type="submit" name="confirm" value="yes" class="bg-green-600 text-white px-4 py-2 rounded-md">Yes, Buy</button>
                <button type="submit" name="confirm" value="no" class="bg-gray-500 text-white px-4 py-2 rounded-md">No</button>
            </form>
        <?php } else { ?>
            <div class="flex flex-wrap gap-3">
                <a href="view_products.php" class="inline-block bg-blue-600 text-white px-4 py-2 rounded-md">Continue Shopping</a>
                <a href="index.php" class="inline-block bg-emerald-600 text-white px-4 py-2 rounded-md">Go to Home Page</a>
            </div>
        <?php } ?>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>