<?php
require 'connection.php';
session_start();
require_once 'auth_status_guard.php';
enforceActiveSession($conn);
if (!isset( $_SESSION['is_logged_in']) == true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: user_dashboard.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: manage_users.php");
    exit;
}

$user_id = $_GET['id'];

$delete_query = "DELETE FROM users WHERE id=$user_id";
$deleted_user = mysqli_query($conn, $delete_query);
if ($deleted_user) {
    header("Location: manage_users.php");
    exit;
} else {
    $message = "Error deleting user: " . mysqli_error($conn);
    $messagetype = "error";
}
?>