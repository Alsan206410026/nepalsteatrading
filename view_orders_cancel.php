<?php
require 'connection.php';
session_start();
require_once 'auth_status_guard.php';
enforceActiveSession($conn);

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
    header("Location: view_orders.php?cancel_status=invalid");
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
    header("Location: view_orders.php?cancel_status=invalid");
    exit;
}

$check_result = mysqli_query($conn, "SELECT id, is_delivered FROM orders WHERE id = {$order_id} AND user_id = {$user_id}");
$order = $check_result ? mysqli_fetch_assoc($check_result) : null;

if ($check_result === false) {
    header("Location: view_orders.php?cancel_status=error");
    exit;
}

if (!$order) {
    header("Location: view_orders.php?cancel_status=notfound");
    exit;
}

if ((int)$order['is_delivered'] === 1) {
    header("Location: view_orders.php?cancel_status=locked");
    exit;
}

mysqli_query($conn, "DELETE FROM order_notifications WHERE order_id = {$order_id} AND user_id = {$user_id}");

$deleted = mysqli_query($conn, "DELETE FROM orders WHERE id = {$order_id} AND user_id = {$user_id} AND is_delivered = 0");

if ($deleted) {
    header("Location: view_orders.php?cancel_status=success");
    exit;
}

header("Location: view_orders.php?cancel_status=error");
exit;
