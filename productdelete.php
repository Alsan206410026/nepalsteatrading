<?php
require 'connection.php';
session_start();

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

$check_stmt = mysqli_prepare($conn, "SELECT id, is_delivered, cancel_reason FROM orders WHERE id = ?");
if (!$check_stmt) {
    header("Location: admin_dashboard.php?delete_status=error");
    exit;
}

mysqli_stmt_bind_param($check_stmt, 'i', $order_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);
$order = mysqli_fetch_assoc($check_result);
mysqli_stmt_close($check_stmt);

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

$notif_stmt = mysqli_prepare($conn, "DELETE FROM order_notifications WHERE order_id = ?");
if ($notif_stmt) {
    mysqli_stmt_bind_param($notif_stmt, 'i', $order_id);
    mysqli_stmt_execute($notif_stmt);
    mysqli_stmt_close($notif_stmt);
}

// Mark as deleted by admin instead of actually deleting
$delete_stmt = mysqli_prepare($conn, "UPDATE orders SET deleted_by_admin = 1 WHERE id = ?");
if (!$delete_stmt) {
    header("Location: admin_dashboard.php?delete_status=error");
    exit;
}

mysqli_stmt_bind_param($delete_stmt, 'i', $order_id);
$deleted = mysqli_stmt_execute($delete_stmt);
mysqli_stmt_close($delete_stmt);

if ($deleted) {
    header("Location: admin_dashboard.php?delete_status=success");
    exit;
}

header("Location: admin_dashboard.php?delete_status=error");
exit;
