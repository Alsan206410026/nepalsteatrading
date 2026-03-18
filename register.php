<?php
require 'connection.php';
$role='user';
$is_valid = true;
if (isset($_POST['submit'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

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
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body>
   <div class="max-w-md w-full mx-auto mt-10 p-2 bg-white rounded-lg shadow-md flex flex-col items-center ">
       <h1 class="text-2xl font-bold mb-4">Register</h1>
       <form action="register.php" method="POST">
          <div class="w-full flex flex-col gap-3  mt-4 items-start">
             <label for="first_name">First Name:</label>
           <input type="text" id="first_name" name="first_name" class="w-full border border-gray-300 rounded-md p-2">

           <label for="last_name">Last Name:</label>
           <input type="text" id="last_name" name="last_name" class="w-full border border-gray-300 rounded-md p-2">

           <label for="email">Email:</label>
           <input type="email" id="email" name="email" class="w-full border border-gray-300 rounded-md p-2">

           <label for="password">Password:</label>
           <input type="password" id="password" name="password" class="w-full border border-gray-300 rounded-md p-2">

           <label for="phone">Phone Number:</label>
            <input type="text" id="phone" name="phone" placeholder="+977XXXXXXXXXX" class="w-full border border-gray-300 rounded-md p-2">

           <label for="address">Address:</label>
           <input type="text" id="address" name="address" class="w-full border border-gray-300 rounded-md p-2">
            <div class="w-full flex justify-between items-center mt-2">
                 <input type="submit" name="submit" id="submit" value="Register" class="bg-blue-500 text-white px-4 py-2 rounded-md cursor-pointer">
                 <a href="login.php"><input type="button" value="Login" class="bg-gray-500 text-white px-4 py-2 rounded-md cursor-pointer"></a>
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