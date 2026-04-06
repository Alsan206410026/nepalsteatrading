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
    <div id="mobileOverlay" class="hidden fixed inset-0 bg-black/40 z-40 lg:hidden"></div>

    <div id="sideNav" class="fixed top-0 left-0 h-screen w-72 bg-blue-900 p-4 overflow-y-auto z-50 transform -translate-x-full transition-transform duration-300 lg:translate-x-0">
        <?php include 'frontend/navbar_admin.php'; ?>
        <div class="mt-4 pt-3 border-t border-blue-700 lg:hidden">
            <button id="closeSidebar" type="button" class="w-full bg-white text-blue-900 font-semibold text-center px-3 py-1 rounded-md">Close</button>
        </div>
    </div>
    
    <div class="lg:hidden p-4 pb-0">
        <button id="menuToggle" type="button" class="inline-flex items-center gap-2 bg-blue-900 text-white px-4 py-2 rounded-md shadow">
            <span class="text-lg leading-none">&#9776;</span>
            <span>Menu</span>
        </button>
    </div>
    
    <div class="lg:ml-72 w-full lg:w-[calc(100%-18rem)] p-4 md:p-6 flex flex-col">
            <h1 class="text-2xl font-bold">Edit users</h1>
            <p class="break-words">You are editing id no <?= $user['id'] ?> user: <?= $name_row['full_name'] ?></p>
            <!-- Look order -->
             <div class="mt-6 border border-gray-300 rounded-md bg-white p-4 sm:p-6 overflow-x-auto">
              <form method="post" class="w-full max-w-md">
                            <div class="mb-3">
                                <label for="role">Role</label>
                                <input type="text" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" name="role"
                                    placeholder="User Role" value="<?= $user['role'] ?>">
                            </div>
                            <div class="mb-3">
                                <label for="status">Status</label>
                                <input type="text" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" name="status" placeholder="User Status" value="<?= $user['status'] ?>">
                            </div>        
                            <input type="submit" value="Update" class="w-full sm:w-auto bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded" name="update">
                        </form>
            </div>
        </div>
    </div>
<script>
(function () {
    const menuToggle = document.getElementById('menuToggle');
    const sideNav = document.getElementById('sideNav');
    const mobileOverlay = document.getElementById('mobileOverlay');
    const closeSidebar = document.getElementById('closeSidebar');
    const navLinks = sideNav ? sideNav.querySelectorAll('a') : [];

    if (!menuToggle || !sideNav || !mobileOverlay || !closeSidebar) return;

    const openMenu = () => {
        sideNav.classList.remove('-translate-x-full');
        mobileOverlay.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    const closeMenu = () => {
        sideNav.classList.add('-translate-x-full');
        mobileOverlay.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    menuToggle.addEventListener('click', openMenu);
    closeSidebar.addEventListener('click', closeMenu);
    mobileOverlay.addEventListener('click', closeMenu);

    navLinks.forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 1024) {
                closeMenu();
            }
        });
    });
})();
</script>
</body>
</html>
<?php mysqli_close($conn); ?>


