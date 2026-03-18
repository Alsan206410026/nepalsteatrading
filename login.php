<?php
require 'connection.php';
session_start();

if (isset($_POST['submit'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
        $messagetype = "error";
    } else {
        $query = "SELECT * FROM users WHERE email='$email'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);

            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['status'] = $user['status'];
                $_SESSION['is_logged_in'] = true;
                if ($_SESSION['role'] === 'admin') {
                    if ($_SESSION['status'] === '1') {
                        header("Location: admin_dashboard.php");
                        exit();
                    } elseif ($_SESSION['status'] === '0') {
                        $message = "Your account is inactive. Please contact the administrator.";
                        $messagetype = "error";
                    } else {
                        $message = "Your account is blocked. Please contact the administrator.";
                        $messagetype = "error";
                    }
                } else {
                    if ($_SESSION['status'] === '1') {
                        header("Location: user_dashboard.php");
                        exit();
                    } elseif ($_SESSION['status'] === '0') {
                        $message = "Your account is inactive. Please contact the administrator.";
                        $messagetype = "error";
                    } else {
                        $message = "Your account is blocked. Please contact the administrator.";
                        $messagetype = "error";
                    }
                }
            } else {
                $message = "Incorrect password.";
                $messagetype = "error";
            }
        } else {
            $message = "Email not found.";
            $messagetype = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body>
   <div class="max-w-md w-full mx-auto mt-10 p-2 bg-white rounded-lg shadow-md flex flex-col items-center ">
       <h1 class="text-2xl font-bold mb-4">Login</h1>
       <form action="login.php" method="POST">
          <div class="w-full flex flex-col gap-3  mt-4 items-start">
             <label for="email">Email:</label>
             <input type="email" id="email" name="email" class="w-full border border-gray-300 rounded-md p-2">

           <label for="password">Password:</label>
           <input type="password" id="password" name="password" class="w-full border border-gray-300 rounded-md p-2">
                <div class="w-full flex justify-between items-center mt-2">

                    <input type="submit" name="submit" id="submit" value="Login" class="bg-blue-500 text-white px-4 py-2 rounded-md cursor-pointer">
                    <a href="register.php"><input type="button" value="Register" class="bg-gray-500 text-white px-4 py-2 rounded-md cursor-pointer"></a>
            </div>
          </div>
          <?php if (isset($message)) { ?>
              <div class="w-full mt-4 p-2 rounded-md <?php echo $messagetype === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                  <?php echo $message; ?>
              </div>
          <?php } ?>
       </form>
   </div>
</body>
</html>