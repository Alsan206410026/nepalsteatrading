<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['contact_submit'])) {
    header('Location: index.php#contactpage');
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');
$query = trim($_POST['message'] ?? '');

if ($name === '' || $email === '' || $address === '' || $query === '') {
    header('Location: index.php#contactpage');
    exit;
}

$safe_name = str_replace(["\r", "\n"], ' ', $name);
$safe_email = str_replace(["\r", "\n"], '', $email);
$safe_address = str_replace(["\r", "\n"], ' ', $address);
$safe_query = str_replace(["\r"], '', $query);

$whatsapp_number = '9779817077458';
$whatsapp_message = "New Contact Query\n\n"
    . "Name: {$safe_name}\n"
    . "Email: {$safe_email}\n"
    . "Address: {$safe_address}\n\n"
    . "Query:\n{$safe_query}";

header('Location: https://wa.me/' . $whatsapp_number . '?text=' . rawurlencode($whatsapp_message));
exit;
