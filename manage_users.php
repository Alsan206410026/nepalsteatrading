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
    <div class="lg:hidden p-4 pb-0">
        <button id="menuToggle" type="button" class="inline-flex items-center gap-2 bg-blue-900 text-white px-4 py-2 rounded-md shadow">
            <span class="text-lg leading-none">&#9776;</span>
            <span>Menu</span>
        </button>
    </div>
    <div class="w-full p-4 md:p-6 flex flex-col lg:flex-row items-stretch lg:items-start gap-4 lg:gap-6">
        <div id="mobileOverlay" class="hidden fixed inset-0 bg-black/40 z-40 lg:hidden"></div>
        <div id="sideNav" class="fixed top-0 left-0 z-50 h-full w-72 max-w-[85%] bg-blue-900 p-4 rounded-r-md transform -translate-x-full transition-transform duration-300 lg:sticky lg:top-4 lg:self-start lg:translate-x-0 lg:h-auto lg:w-1/5 lg:rounded-md">
            <div class="lg:hidden flex justify-end mb-3">
                <button id="closeSidebar" type="button" class="bg-white text-blue-900 px-3 py-1 rounded-md font-semibold">Close</button>
            </div>
            <?php include 'frontend/navbar_admin.php'; ?>
        </div>
        <div class="w-full lg:w-4/5 mt-2">
            <h1 class="text-2xl font-bold">Manage Users</h1>
            <p>Welcome to the user management page. Here you can view, edit, and delete user accounts.</p>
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
                     
                        <tr class="<?php echo ($row['role'] === 'admin') ? 'bg-green-100 hover:bg-green-200' : 'hover:bg-gray-50'; ?>">
                            <td class="p-3 border border-gray-300"><?php echo $row['id']; ?></td>
                            <td class="p-3 border border-gray-300"><?php echo $row['full_name']; ?></td>
                            <td class="p-3 border border-gray-300"><?php echo $row['email']; ?></td>
                            <td class="p-3 border border-gray-300"><?php echo $row['role']; ?></td>
                            <td class="p-3 border border-gray-300"><?php echo $row['status']; ?></td>
                           
                            <td class="p-3 border border-gray-300">
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <a href="users_edit.php?id=<?php echo $row['id']; ?>" class="bg-blue-500 text-white px-3 py-1 rounded-md text-center">Edit</a>
                                    <a href="users_delete.php?id=<?php echo $row['id']; ?>" class="bg-red-500 text-white px-3 py-1 rounded-md text-center">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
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



