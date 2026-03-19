<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "nepals";
$port = 3307;
$conn = mysqli_connect($servername, $username, $password, $dbname, $port);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Create all required tables automatically
function initializeDatabase($conn) {
    // Users table
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100),
        last_name VARCHAR(100),
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        address VARCHAR(255),
        role ENUM('user', 'admin') DEFAULT 'user',
        status TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // OTP requests for phone verification
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS registration_otps (
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone VARCHAR(20) NOT NULL,
        code_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        attempts INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Products table
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_name VARCHAR(255) NOT NULL,
        slug VARCHAR(255) UNIQUE,
        price DECIMAL(10, 2) NOT NULL,
        description TEXT,
        image VARCHAR(255),
        stock INT DEFAULT 0,
        stock_disabled_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Orders table
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        unit_price DECIMAL(10, 2) NOT NULL,
        total_price DECIMAL(10, 2) NOT NULL,
        is_delivered TINYINT(1) DEFAULT 0,
        cancel_reason VARCHAR(255),
        deleted_by_admin TINYINT(1) DEFAULT 0,
        deleted_by_user TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (product_id) REFERENCES products(id)
    )");

    // Order notifications table
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS order_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        order_id INT NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (order_id) REFERENCES orders(id)
    )");

    // Add missing columns to products table if needed
    $stock_column = mysqli_query($conn, "SHOW COLUMNS FROM products LIKE 'stock'");
    if (!$stock_column || mysqli_num_rows($stock_column) === 0) {
        mysqli_query($conn, "ALTER TABLE products ADD COLUMN stock INT DEFAULT 0");
    }

    $stock_disabled_at = mysqli_query($conn, "SHOW COLUMNS FROM products LIKE 'stock_disabled_at'");
    if (!$stock_disabled_at || mysqli_num_rows($stock_disabled_at) === 0) {
        mysqli_query($conn, "ALTER TABLE products ADD COLUMN stock_disabled_at TIMESTAMP NULL");
    }

    // Add missing columns to orders table if needed
    $is_delivered = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'is_delivered'");
    if (!$is_delivered || mysqli_num_rows($is_delivered) === 0) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN is_delivered TINYINT(1) DEFAULT 0");
    }

    $cancel_reason = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'cancel_reason'");
    if (!$cancel_reason || mysqli_num_rows($cancel_reason) === 0) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN cancel_reason VARCHAR(255)");
    }

    $deleted_by_admin = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'deleted_by_admin'");
    if (!$deleted_by_admin || mysqli_num_rows($deleted_by_admin) === 0) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN deleted_by_admin TINYINT(1) DEFAULT 0");
    }

    $deleted_by_user = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'deleted_by_user'");
    if (!$deleted_by_user || mysqli_num_rows($deleted_by_user) === 0) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN deleted_by_user TINYINT(1) DEFAULT 0");
    }

    // Add missing columns to users table if needed
    $first_name = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'first_name'");
    if (!$first_name || mysqli_num_rows($first_name) === 0) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN first_name VARCHAR(100)");
    }

    $last_name = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'last_name'");
    if (!$last_name || mysqli_num_rows($last_name) === 0) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN last_name VARCHAR(100)");
    }

    $phone = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'phone'");
    if (!$phone || mysqli_num_rows($phone) === 0) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN phone VARCHAR(20)");
    }

    $address = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'address'");
    if (!$address || mysqli_num_rows($address) === 0) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN address VARCHAR(255)");
    }

    $status = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'status'");
    if (!$status || mysqli_num_rows($status) === 0) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN status TINYINT(1) NOT NULL DEFAULT 1");
    }
}

// Initialize database on connection
initializeDatabase($conn);
?>