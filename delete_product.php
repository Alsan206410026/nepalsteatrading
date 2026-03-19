<?php
require 'connection.php';
$productId = $_GET['id'];

$selectQuery = "SELECT id, image FROM products WHERE id = '$productId'";
$result = mysqli_query($conn, $selectQuery);

if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    $imageName = $row['image'];
    $imagePath = 'upload/product/' . $imageName;

    if (!empty($imageName) && file_exists($imagePath)) {
        unlink($imagePath);
    }

    $deleteQuery = "DELETE FROM products WHERE id = '$productId'";
    if (mysqli_query($conn, $deleteQuery) === TRUE) {
        header('Location: manage_products.php');
        exit;
    }
} else {
    echo 'Product not found.';
}

$conn->close();
