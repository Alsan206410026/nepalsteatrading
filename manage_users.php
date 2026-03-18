<?php
require 'connection.php';
session_start();
if (!isset( $_SESSION['is_logged_in']) == true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: user_dashboard.php");
    exit;
}

$message = '';
$messagetype = 'error';

$result = mysqli_query($conn, "SELECT id, CONCAT(first_name, ' ', last_name) AS full_name, email, role, status FROM users");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Page</title>
     <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="w-full p-6 flex items-start gap-6">
        <div class="w-1/5 h-screen bg-blue-900 p-4 rounded-md">
            <?php include 'frontend/navbar_admin.php'; ?>
        </div>
        <div class="w-4/5 mt-2">
            <h1 class="text-2xl font-bold">Admin Dashboard</h1>
            <p>Welcome to the admin dashboard. Here you can manage users and content.</p>
            <?php if ($message !== '') { ?>
                <div class="mt-3 mb-3 p-2 rounded-md <?php echo $messagetype === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php } ?>
            <!-- Look order -->
             <div class="mt-6 overflow-x-auto">
             <table class="min-w-full bg-white border border-gray-300">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="text-left p-3 border border-gray-300">User ID</th>
                        <th class="text-left p-3 border border-gray-300">Full Name</th>
                        <th class="text-left p-3 border border-gray-300">Email</th>
                        <th class="text-left p-3 border border-gray-300">Role</th>
                        <th class="text-left p-3 border border-gray-300">Status</th>
                        <th></th>
                      </tr>
                </thead>
                <tbody>
                    <!-- User rows will be populated dynamically -->    
                    <?php
                     while($row = mysqli_fetch_assoc($result)) { ?>
                     
                        <tr class="hover:bg-gray-50">
                            <td class="p-3 border border-gray-300"><?php echo $row['id']; ?></td>
                            <td class="p-3 border border-gray-300"><?php echo $row['full_name']; ?></td>
                            <td class="p-3 border border-gray-300"><?php echo $row['email']; ?></td>
                            <td class="p-3 border border-gray-300"><?php echo $row['role']; ?></td>
                            <td class="p-3 border border-gray-300"><?php echo $row['status']; ?></td>
                           
                            <td class="flex gap-2 p-3 border border-gray-300">
                                <a href="users_edit.php?id=<?php echo $row['id']; ?>" class="bg-blue-500 text-white px-3 py-1 rounded-md">Edit</a>
                                <a href="users_delete.php?id=<?php echo $row['id']; ?>" class="bg-red-500 text-white px-3 py-1 rounded-md">Delete</a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>