

<?php
require 'connection.php';
session_start();
if (!isset( $_SESSION['is_logged_in']) == true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'user') {
    header("Location: admin_dashboard.php");
    exit;
}

$full_name =  $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
     <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="w-full p-6 flex items-start gap-6">
        <div class="w-1/5 h-screen bg-blue-900 p-4 rounded-md">
            <?php include 'frontend/navbar_user.php'; ?>
        </div>
        <div class="w-4/5 mt-2">
            <h1 class="text-2xl font-bold">User Dashboard</h1>
            <p>Welcome, <?php echo $full_name; ?>! to the user dashboard. Here you can view your information and manage your account.</p>
            <!-- Look order -->
             <div class="mt-6 overflow-x-auto">
         
            </div>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>