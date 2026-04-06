<?php
require 'connection.php';
session_start();
require_once 'auth_status_guard.php';
enforceActiveSession($conn);

if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: user_dashboard.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: admin_dashboard.php?delete_status=invalid");
    exit;
}

$order_id = (int)$_GET['id'];
if ($order_id <= 0) {
    header("Location: admin_dashboard.php?delete_status=invalid");
    exit;
}

$check_result = mysqli_query($conn, "SELECT id, is_delivered, cancel_reason FROM orders WHERE id = {$order_id}");
$order = $check_result ? mysqli_fetch_assoc($check_result) : null;

if ($check_result === false) {
    header("Location: admin_dashboard.php?delete_status=error");
    exit;
}

if (!$order) {
    header("Location: admin_dashboard.php?delete_status=notfound");
    exit;
}

// Allow deletion only if order is delivered OR cancelled
$is_delivered = (int)$order['is_delivered'] === 1;
$is_cancelled = !empty($order['cancel_reason']);

if (!$is_delivered && !$is_cancelled) {
    header("Location: admin_dashboard.php?delete_status=notdelivered");
    exit;
}

mysqli_query($conn, "DELETE FROM order_notifications WHERE order_id = {$order_id}");

// Mark as deleted by admin instead of actually deleting
$deleted = mysqli_query($conn, "UPDATE orders SET deleted_by_admin = 1 WHERE id = {$order_id}");

if ($deleted) {
    header("Location: admin_dashboard.php?delete_status=success");
    exit;
}

header("Location: admin_dashboard.php?delete_status=error");
exit;
