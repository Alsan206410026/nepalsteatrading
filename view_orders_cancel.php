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

if (!isset($_GET['id'])) {
    header("Location: view_orders.php?cancel_status=invalid");
    exit;
}

$order_id = (int)$_GET['id'];
$user_id = (int)$_SESSION['user_id'];

if ($order_id <= 0) {
    header("Location: view_orders.php?cancel_status=invalid");
    exit;
}

$check_stmt = mysqli_prepare($conn, "SELECT id, is_delivered FROM orders WHERE id = ? AND user_id = ?");
if (!$check_stmt) {
    header("Location: view_orders.php?cancel_status=error");
    exit;
}

mysqli_stmt_bind_param($check_stmt, 'ii', $order_id, $user_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);
$order = mysqli_fetch_assoc($check_result);
mysqli_stmt_close($check_stmt);

if (!$order) {
    header("Location: view_orders.php?cancel_status=notfound");
    exit;
}

if ((int)$order['is_delivered'] === 1) {
    header("Location: view_orders.php?cancel_status=locked");
    exit;
}

$notif_stmt = mysqli_prepare($conn, "DELETE FROM order_notifications WHERE order_id = ? AND user_id = ?");
if ($notif_stmt) {
    mysqli_stmt_bind_param($notif_stmt, 'ii', $order_id, $user_id);
    mysqli_stmt_execute($notif_stmt);
    mysqli_stmt_close($notif_stmt);
}

$delete_stmt = mysqli_prepare($conn, "DELETE FROM orders WHERE id = ? AND user_id = ? AND is_delivered = 0");
if (!$delete_stmt) {
    header("Location: view_orders.php?cancel_status=error");
    exit;
}

mysqli_stmt_bind_param($delete_stmt, 'ii', $order_id, $user_id);
$deleted = mysqli_stmt_execute($delete_stmt);
mysqli_stmt_close($delete_stmt);

if ($deleted) {
    header("Location: view_orders.php?cancel_status=success");
    exit;
}

header("Location: view_orders.php?cancel_status=error");
exit;
