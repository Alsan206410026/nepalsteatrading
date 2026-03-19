<?php
require 'connection.php';
session_start();

if (isset($_POST['submit'])) {
    $email = trim($_POST['email'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if ($email === '' || $new_password === '' || $confirm_password === '') {
        $message = 'Please fill in all fields.';
        $messagetype = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messagetype = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = 'Password must be at least 6 characters long.';
        $messagetype = 'error';
    } elseif ($new_password !== $confirm_password) {
        $message = 'Passwords do not match.';
        $messagetype = 'error';
    } else {
        $check_query = "SELECT id FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $check_query);

        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $safe_password = mysqli_real_escape_string($conn, $hashed_password);

            $update_query = "UPDATE users SET password = '$safe_password' WHERE id = " . (int)$user['id'];
            if (mysqli_query($conn, $update_query)) {
                $message = 'Password reset successful. You can now log in.';
                $messagetype = 'success';
            } else {
                $message = 'Unable to reset password right now.';
                $messagetype = 'error';
            }
        } elseif ($result) {
            $message = 'Email not found.';
            $messagetype = 'error';
        } else {
            $message = 'Unable to process your request right now.';
            $messagetype = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background: radial-gradient(circle at 20% 20%, #f8d9a0 0%, #f4e1bc 30%, #cfe7d7 70%, #b7d9c2 100%);
        }

        .tea-title {
            font-family: 'Playfair Display', serif;
        }

        .tea-card {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.65);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full p-5 sm:p-7 rounded-2xl shadow-xl tea-card">
        <div class="mb-5">
            <p class="text-xs tracking-[0.25em] uppercase text-emerald-700 font-bold">Tea Vibes</p>
            <h1 class="tea-title text-3xl text-amber-900">Reset Password</h1>
            <p class="text-sm text-gray-700 mt-1">Enter your email and set a new password.</p>
        </div>

        <form action="forgot_password.php" method="POST" class="w-full">
            <div class="w-full flex flex-col gap-3">
                <label for="email" class="text-sm font-semibold text-gray-700">Email</label>
                <input type="email" id="email" name="email" class="w-full border border-amber-200 rounded-xl p-3 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">

                <label for="new_password" class="text-sm font-semibold text-gray-700">New Password</label>
                <input type="password" id="new_password" name="new_password" class="w-full border border-amber-200 rounded-xl p-3 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">

                <label for="confirm_password" class="text-sm font-semibold text-gray-700">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="w-full border border-amber-200 rounded-xl p-3 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">

                <div class="w-full flex flex-col sm:flex-row gap-2 sm:justify-between sm:items-center mt-2">
                    <input type="submit" name="submit" value="Reset Password" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl cursor-pointer font-semibold">
                    <a href="login.php" class="w-full sm:w-auto">
                        <input type="button" value="Back to Login" class="w-full sm:w-auto bg-amber-500 hover:bg-amber-600 text-white px-5 py-2.5 rounded-xl cursor-pointer font-semibold">
                    </a>
                </div>
            </div>

            <?php if (isset($message)) { ?>
                <div class="w-full mt-4 p-3 rounded-xl <?php echo $messagetype === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php } ?>
        </form>
    </div>
</body>
</html>
