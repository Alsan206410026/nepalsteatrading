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

if (!isset($_GET['id'])) {
    header("Location: manage_users.php");
    exit;
}

$user_id = $_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");

$name = "SELECT CONCAT(first_name, ' ', last_name) AS full_name FROM users WHERE id = $user_id";
$name_result = mysqli_query($conn, $name);
$name_row = mysqli_fetch_assoc($name_result);
$user = mysqli_fetch_assoc($result);

if(isset($_POST['update'])) {
    $role = $_POST['role'];
    $status = $_POST['status'];
    $update_query = "UPDATE users SET role='$role', status='$status' WHERE id=$user_id";
    $updated_user = mysqli_query($conn, $update_query);
    
    if ($updated_user) {
        header("Location: manage_users.php");
        exit;
    } else {
        $message = "Error updating user: " . mysqli_error($conn);
        $messagetype = "error";
    }
}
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
            <h1 class="text-2xl font-bold">Edit users</h1>
 <p>You are editing id no <?= $user['id'] ?>  user: <?= $name_row['full_name'] ?> </p>
            <!-- Look order -->
             <div class="mt-6 mx-auto border border-gray-300 overflow-x-auto">
              <form method="post" class="w-full max-w-md p-4 bg-white rounded-md shadow-md">
                            <div class="mb-3">
                                <label for="role">Role</label>
                                <input type="text" class="border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" name="role"
                                    placeholder="User Role" value="<?= $user['role'] ?>">
                            </div>
                            <div class="mb-3">
                                <label for="status">Status</label>
                                <input type="text" class="border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" name="status" placeholder="User Status" value="<?= $user['status'] ?>">
                            </div>        
                            <input type="submit" value="Update" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded" name="update">
                        </form>
            </div>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>