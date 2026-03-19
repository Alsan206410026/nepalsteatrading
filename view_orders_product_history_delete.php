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

function decodeOrderToken($token, $user_id) {
    if (!is_string($token) || $token === '') {
        return 0;
    }

    $raw = base_convert(strtolower($token), 36, 10);
    if (!is_numeric($raw)) {
        return 0;
    }

    $raw_int = (int)$raw;
    $candidate = $raw_int - (((int)$user_id * 13) + 7);
    if ($candidate <= 0 || ($candidate % 97) !== 0) {
        return 0;
    }

    return (int)($candidate / 97);
}

if (!isset($_GET['oid']) && !isset($_GET['id'])) {
    header("Location: view_orders.php?delete_status=invalid");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$order_id = 0;

if (isset($_GET['oid'])) {
    $order_id = decodeOrderToken($_GET['oid'], $user_id);
} elseif (isset($_GET['id'])) {
    // Legacy fallback for old links.
    $order_id = (int)$_GET['id'];
}

if ($order_id <= 0) {
    header("Location: view_orders.php?delete_status=invalid");
    exit;
}

$check_stmt = mysqli_prepare($conn, "SELECT id, is_delivered, cancel_reason FROM orders WHERE id = ? AND user_id = ?");
if (!$check_stmt) {
    header("Location: view_orders.php?delete_status=error");
    exit;
}

mysqli_stmt_bind_param($check_stmt, 'ii', $order_id, $user_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);
$order = mysqli_fetch_assoc($check_result);
mysqli_stmt_close($check_stmt);

if (!$order) {
    header("Location: view_orders.php?delete_status=notfound");
    exit;
}

// Allow deletion only if order is delivered OR cancelled
$is_delivered = (int)$order['is_delivered'] === 1;
$is_cancelled = !empty($order['cancel_reason']);

if (!$is_delivered && !$is_cancelled) {
    header("Location: view_orders.php?delete_status=notdelivered");
    exit;
}

$notif_stmt = mysqli_prepare($conn, "DELETE FROM order_notifications WHERE order_id = ? AND user_id = ?");
if ($notif_stmt) {
    mysqli_stmt_bind_param($notif_stmt, 'ii', $order_id, $user_id);
    mysqli_stmt_execute($notif_stmt);
    mysqli_stmt_close($notif_stmt);
}

// Mark as deleted by user instead of actually deleting
$delete_stmt = mysqli_prepare($conn, "UPDATE orders SET deleted_by_user = 1 WHERE id = ? AND user_id = ?");
if (!$delete_stmt) {
    header("Location: view_orders.php?delete_status=error");
    exit;
}

mysqli_stmt_bind_param($delete_stmt, 'ii', $order_id, $user_id);
$deleted = mysqli_stmt_execute($delete_stmt);
mysqli_stmt_close($delete_stmt);

if ($deleted) {
    header("Location: view_orders.php?delete_status=success");
    exit;
}

header("Location: view_orders.php?delete_status=error");
exit;
