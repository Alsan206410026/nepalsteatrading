<?php
require 'connection.php';
session_start();
require_once 'auth_status_guard.php';
enforceActiveSession($conn);

if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: user_dashboard.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: manage_products.php?delete_status=invalid');
    exit;
}

$product_id = $_GET['id'];

$check_sql = "SELECT image FROM products WHERE id = $product_id";
$check_result = mysqli_query($conn, $check_sql);

if (!$check_result) {
    header('Location: manage_products.php?delete_status=error');
    exit;
}

$product = mysqli_fetch_assoc($check_result);

if (!$product) {
    header('Location: manage_products.php?delete_status=notfound');
    exit;
}

// Delete image file first, then delete row.
if (!empty($product['image'])) {
    $safe_image = basename($product['image']);
    $image_path = __DIR__ . '/upload/product/' . $safe_image;

    if (is_file($image_path)) {
        @unlink($image_path);
    }
}

$delete_sql = "DELETE FROM products WHERE id = $product_id";
$deleted = mysqli_query($conn, $delete_sql);

if (!$deleted) {
    header('Location: manage_products.php?delete_status=error');
    exit;
}

header('Location: manage_products.php?delete_status=success');
exit;
