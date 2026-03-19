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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background: radial-gradient(circle at 15% 20%, #f8d9a0 0%, #f4e1bc 30%, #cfe7d7 68%, #b7d9c2 100%);
        }

        .tea-title {
            font-family: 'Playfair Display', serif;
        }

        .tea-card {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.65);
            animation: floatCard 4s ease-in-out infinite;
        }

        .steam {
            width: 14px;
            height: 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.75);
            animation: steamUp 2.5s ease-in-out infinite;
        }

        .steam:nth-child(2) { animation-delay: 0.5s; }
        .steam:nth-child(3) { animation-delay: 1s; }

        .tea-bg-bubble {
            position: absolute;
            border-radius: 999px;
            filter: blur(1px);
            animation: drift 9s linear infinite alternate;
        }

        @keyframes floatCard {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        @keyframes steamUp {
            0% { transform: translateY(0) scale(0.9); opacity: 0.2; }
            50% { opacity: 0.8; }
            100% { transform: translateY(-18px) scale(1.15); opacity: 0; }
        }

        @keyframes drift {
            from { transform: translateY(0) translateX(0); }
            to { transform: translateY(-20px) translateX(18px); }
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
   <div class="tea-bg-bubble w-36 h-36 bg-orange-200/80 top-8 left-8"></div>
   <div class="tea-bg-bubble w-24 h-24 bg-emerald-200/80 bottom-16 left-1/4"></div>
   <div class="tea-bg-bubble w-40 h-40 bg-amber-100/80 top-20 right-8"></div>
   <div class="tea-bg-bubble w-28 h-28 bg-lime-200/70 bottom-10 right-1/3"></div>

   <div class="max-w-md w-full p-5 sm:p-7 rounded-2xl shadow-xl tea-card relative z-10">
       <div class="flex items-start justify-between gap-3 mb-5">
            <div>
                <p class="text-xs tracking-[0.25em] uppercase text-emerald-700 font-bold">Nepal's Tea Trading</p>
                <h1 class="tea-title text-3xl text-amber-900">Welcome Back</h1>
                <p class="text-sm text-gray-700 mt-1">Sip in and continue your tea journey.</p>
            </div>
            <div class="mt-1">
                <div class="flex justify-center gap-1 mb-1">
                    <span class="steam"></span>
                    <span class="steam"></span>
                    <span class="steam"></span>
                </div>
                <div class="w-10 h-7 border-2 border-amber-900 rounded-b-xl rounded-t-md relative">
                    <span class="absolute -right-2 top-1 w-2.5 h-3 border-2 border-amber-900 rounded-r-full"></span>
                </div>
            </div>
       </div>

       <form action="login.php" method="POST" class="w-full">
          <div class="w-full flex flex-col gap-3 items-start">
             <label for="email" class="text-sm font-semibold text-gray-700">Email</label>
             <input type="email" id="email" name="email" class="w-full border border-amber-200 rounded-xl p-3 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">

             <label for="password" class="text-sm font-semibold text-gray-700">Password</label>
             <input type="password" id="password" name="password" class="w-full border border-amber-200 rounded-xl p-3 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">
                 <a href="forgot_password.php" class="text-sm text-emerald-700 hover:text-emerald-800 font-semibold">Forgot Password?</a>

             <div class="w-full flex flex-col sm:flex-row gap-2 sm:justify-between sm:items-center mt-2">
                <input type="submit" name="submit" id="submit" value="Login" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl cursor-pointer font-semibold">
                <div class="w-full sm:w-auto flex flex-col sm:flex-row gap-2">
                    <a href="register.php" class="w-full sm:w-auto">
                        <input type="button" value="Create Account" class="w-full sm:w-auto bg-amber-500 hover:bg-amber-600 text-white px-5 py-2.5 rounded-xl cursor-pointer font-semibold">
                    </a>
                    <a href="index.php" class="w-full sm:w-auto">
                        <input type="button" value="Home Page" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl cursor-pointer font-semibold">
                    </a>
                </div>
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