<?php
include 'config.php';
session_start();

$message = '';

if (isset($_POST['submit'])) {
    
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $pass = $_POST['pass'];
    $cpass = $_POST['cpass'];

    
    if (empty($name) || empty($email) || empty($pass) || empty($cpass)) {
        $message = 'All fields are required!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address!';
    } elseif (!preg_match('/@gmail\.com$/', $email)) {
        $message = 'Email must be end with @gmail.com!';
    } elseif (preg_match('/^[0-9]/', $email)) {
        $message = 'Email address cannot start with a number!';
    } elseif (strlen($pass) < 8) {
        $message = 'Password must be at least 8 characters long!';
    } elseif ($pass != $cpass) {
        $message = 'Confirm password does not match!';
    } else {
        
        $select = mysqli_query($conn, "SELECT * FROM `users` WHERE email = '$email'") or die('query failed');

        if (mysqli_num_rows($select) > 0) {
            $message = 'User with this email already exists!';
        } else {

            $admin_check = mysqli_query($conn, "SELECT * FROM `users` WHERE user_type = 'admin'");
            $user_type = (mysqli_num_rows($admin_check) == 0) ? 'admin' : 'user';

            
            $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);
            $insert_query = "INSERT INTO `users`(name, email, password, user_type) VALUES('$name', '$email', '$hashed_pass', '$user_type')";

            if (mysqli_query($conn, $insert_query)) {
                header('location:login.php');
                exit();
            } else {
                $message = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Glowcare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            font-family: 'Rubik', sans-serif;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f5f5f5;
        }

        .form-container {
            background: #fff;
            padding: 30px 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 350px;
            text-align: center;
        }

        .form-container h3 {
            margin-bottom: 15px;
            font-size: 24px;
            color: #e84393;
        }

        .error-message {
            background: #ffe6e6;
            color: #f44336;
            font-size: 14px;
            padding: 8px 10px;
            border-radius: 8px;
            margin-bottom: 12px;
            text-align: left;
        }

        .form-container .box {
            width: 100%;
            padding: 10px 12px;
            margin: 8px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 15px;
            box-sizing: border-box;
        }

        .form-container .box:focus {
            border-color: #e84393;
            outline: none;
        }

        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #e84393;
        }

        .form-container .btn {
            width: 100%;
            padding: 12px;
            background: #e84393;
            border: none;
            border-radius: 8px;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
            margin-top: 12px;
            font-weight: bold;
            transition: 0.3s;
        }

        .form-container .btn:hover {
            background: #c7327a;
        }

        .form-container p {
            margin-top: 15px;
            font-size: 14px;
            color: #555;
        }

        .form-container p a {
            color: #e84393;
            font-weight: 500;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <section class="form-container">
        <form action="" method="post">
            <h3>Join us today</h3>

            <?php if (!empty($message)): ?>
                <div class="error-message"><?= $message ?></div>
            <?php endif; ?>

            <input type="text" name="name" class="box" placeholder="Full Name" required>
            <input type="email" name="email" class="box" placeholder="Email Address" required>

            <div class="password-wrapper">
                <input type="password" name="pass" class="box" placeholder="Create Password" required id="password">
                <i class="fas fa-eye toggle-password" onclick="toggleVisibility('password', this)"></i>
            </div>

            <div class="password-wrapper">
                <input type="password" name="cpass" class="box" placeholder="Confirm Password" required id="cpassword">
                <i class="fas fa-eye toggle-password" onclick="toggleVisibility('cpassword', this)"></i>
            </div>

            <input type="submit" class="btn" name="submit" value="Create Account">
            <p>Already a member? <a href="login.php">Sign In</a></p>
        </form>
    </section>

    <script>
        function toggleVisibility(id, icon) {
            const input = document.getElementById(id);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = "password";
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>

</html>