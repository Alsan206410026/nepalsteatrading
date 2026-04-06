<?php
require 'connection.php';
$role='user';
if (isset($_POST['submit'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $is_valid = true;

    if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($phone) || empty($address)) {
        $message = "All fields are required.";
        $messagetype = "error";
        $is_valid = false;
    }

// phone number validation for Nepalese format
   if (!preg_match('/^\+977\d{10}$/', $phone)) {
       $message = "Invalid phone number format. Please use +977XXXXXXXXXX.";
       $messagetype = "error";
       $is_valid = false;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $message = "Invalid email format.";
      $messagetype = "error";
      $is_valid = false;

    }
    if (strlen($password) < 6) {
       $message = "Password must be at least 6 characters long.";
       $messagetype = "error";
       $is_valid = false;

    }
    $checl_email_query = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $checl_email_query);
    if (mysqli_num_rows($result) > 0) {
       $message = "Email already exists. Please use a different email.";
       $messagetype = "error";
       $is_valid = false;
    } else if ($is_valid){
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $insert_query = "INSERT INTO users (first_name, last_name, email, password, phone, address, role) VALUES ('$first_name', '$last_name', '$email', '$hashed_password', '$phone', '$address', '$role')";
        if (mysqli_query($conn, $insert_query)) {
           $message = "Registration successful. You can now log in.";
           $messagetype = "success";
        } else {
              $message = "Error: " . mysqli_error($conn);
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
    <title>Register</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background: radial-gradient(circle at 80% 18%, #ffe0a7 0%, #f5e8c9 34%, #d2eadb 68%, #b9dcc6 100%);
        }

        .tea-title {
            font-family: 'Playfair Display', serif;
        }

        .tea-card {
            background: rgba(255, 255, 255, 0.84);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.65);
            animation: floatCard 4.2s ease-in-out infinite;
        }

        .leaf {
            position: absolute;
            width: 18px;
            height: 12px;
            background: rgba(44, 130, 87, 0.7);
            border-radius: 70% 30% 70% 30%;
            transform: rotate(-18deg);
            animation: sway 3.5s ease-in-out infinite;
        }

        .leaf:nth-child(2) {
            animation-delay: 0.7s;
            transform: rotate(18deg);
        }

        .tea-bg-orb {
            position: absolute;
            border-radius: 999px;
            animation: drift 10s ease-in-out infinite alternate;
        }

        @keyframes floatCard {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        @keyframes drift {
            from { transform: translateY(0) translateX(0); }
            to { transform: translateY(-24px) translateX(14px); }
        }

        @keyframes sway {
            0%, 100% { transform: rotate(-18deg); }
            50% { transform: rotate(-6deg); }
        }
    </style>
</head>
<body class="min-h-screen flex items-start sm:items-center justify-center p-2 sm:p-4 relative overflow-x-hidden overflow-y-auto">
   <div class="tea-bg-orb w-40 h-40 bg-amber-200/80 top-10 left-6"></div>
   <div class="tea-bg-orb w-28 h-28 bg-emerald-200/80 bottom-12 left-1/3"></div>
   <div class="tea-bg-orb w-44 h-44 bg-lime-200/70 top-14 right-8"></div>

    <div class="w-full max-w-xl p-4 sm:p-6 rounded-xl sm:rounded-2xl shadow-xl tea-card relative z-10 my-4 sm:my-8">
       <div class="flex items-start justify-between gap-4 mb-5">
            <div>
                <p class="text-xs tracking-[0.25em] uppercase text-emerald-700 font-bold">Nepal's Tea Trading</p>
                <h1 class="tea-title text-3xl text-amber-900">Create Account</h1>
                <p class="text-sm text-gray-700 mt-1">Join and start ordering your favorite tea picks.</p>
            </div>
            <div class="relative w-10 h-7 mt-1">
                <span class="leaf top-0 left-0"></span>
                <span class="leaf top-2 left-4"></span>
            </div>
       </div>

             <form action="register.php" method="POST" class="w-full">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3 mt-2">
            <div class="sm:col-span-1">
              <label for="first_name" class="text-sm font-semibold text-gray-700">First Name</label>
                            <input type="text" id="first_name" name="first_name" class="mt-1 w-full border border-amber-200 rounded-xl p-2.5 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">
            </div>
            <div class="sm:col-span-1">
              <label for="last_name" class="text-sm font-semibold text-gray-700">Last Name</label>
                            <input type="text" id="last_name" name="last_name" class="mt-1 w-full border border-amber-200 rounded-xl p-2.5 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">
            </div>

            <div class="sm:col-span-2">
              <label for="email" class="text-sm font-semibold text-gray-700">Email</label>
                            <input type="email" id="email" name="email" class="mt-1 w-full border border-amber-200 rounded-xl p-2.5 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">
            </div>

            <div class="sm:col-span-1">
              <label for="password" class="text-sm font-semibold text-gray-700">Password</label>
                            <input type="password" id="password" name="password" class="mt-1 w-full border border-amber-200 rounded-xl p-2.5 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">
            </div>
            <div class="sm:col-span-1">
              <label for="phone" class="text-sm font-semibold text-gray-700">Phone Number</label>
                            <input type="text" id="phone" name="phone" placeholder="+977XXXXXXXXXX" class="mt-1 w-full border border-amber-200 rounded-xl p-2.5 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">
            </div>

            <div class="sm:col-span-2">
              <label for="address" class="text-sm font-semibold text-gray-700">Address</label>
                            <input type="text" id="address" name="address" class="mt-1 w-full border border-amber-200 rounded-xl p-2.5 bg-white/90 focus:outline-none focus:ring-2 focus:ring-emerald-300">
            </div>
          </div>

                    <div class="w-full flex flex-col sm:flex-row gap-2 sm:justify-between sm:items-center mt-4">
             <input type="submit" name="submit" id="submit" value="Register" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl cursor-pointer font-semibold">
                 <div class="w-full sm:w-auto flex flex-col sm:flex-row gap-2">
                     <a href="login.php" class="w-full sm:w-auto">
                          <input type="button" value="Back to Login" class="w-full sm:w-auto bg-amber-500 hover:bg-amber-600 text-white px-5 py-2.5 rounded-xl cursor-pointer font-semibold">
                     </a>
                     <a href="index.php" class="w-full sm:w-auto">
                          <input type="button" value="Home Page" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl cursor-pointer font-semibold">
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