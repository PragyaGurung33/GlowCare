<?php
include 'config.php';
session_start();

$message = '';

if (isset($_POST['submit'])) {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $pass = $_POST['pass'];

    $select = mysqli_query($conn, "SELECT * FROM `users` WHERE email = '$email'");

    if (mysqli_num_rows($select) > 0) {
        $row = mysqli_fetch_assoc($select);

        // Verification using modern password_verify
        if (password_verify($pass, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['user_type'];
            header('location:' . ($row['user_type'] == 'admin' ? 'admin_page.php' : 'home.php'));
            exit();
        } else {
            $message = 'Incorrect password!';
        }
    } else {
        $message = 'No account found with this email!';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Login | Glowcare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Rubik', sans-serif;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f5f5f5;
            margin: 0;
        }

        .form-container {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            width: 350px;
            text-align: center;
        }

        .box {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 15px;
        }

        .password-container {
            position: relative;
            width: 100%;
        }

        .password-container i {
            position: absolute;
            right: 15px;
            top: 20px;
            cursor: pointer;
            color: #e84393;
        }

        .btn {
            width: 100%;
            padding: 12px;
            background: #e84393;
            border: none;
            border-radius: 8px;
            color: #fff;
            cursor: pointer;
            font-weight: bold;
            margin-top: 10px;
        }

        .error-message {
            color: #f44336;
            background: #ffe6e6;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px;
            font-size: 14px;
        }

        a {
            text-decoration: none;
            color: #e84393;
        }
    </style>
</head>

<body>
    <div class="form-container">
        <form action="" method="post">
            <h3 style="color: #333;">Welcome Back</h3>
            <?php if ($message) echo '<div class="error-message">' . $message . '</div>'; ?>

            <input type="email" name="email" class="box" placeholder="Email Address" required>

            <div class="password-container">
                <input type="password" name="pass" id="login-pass" class="box" placeholder="Password" required>
                <i class="fas fa-eye" id="toggleEye" onclick="togglePassword()"></i>
            </div>

            <div style="text-align: right; margin-bottom: 15px;">
                <a href="forgot_password.php" style="font-size: 12px;">Forgot password?</a>
            </div>

            <input type="submit" name="submit" value="Sign In" class="btn">

            <p style="font-size: 14px; margin-top: 20px; color: #666;">
                Don't have an account? <a href="register.php">Create an account</a>
            </p>
        </form>
    </div>

    <script>
        function togglePassword() {
            const passField = document.getElementById('login-pass');
            const eyeIcon = document.getElementById('toggleEye');
            if (passField.type === "password") {
                passField.type = "text";
                eyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passField.type = "password";
                eyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>

</html>