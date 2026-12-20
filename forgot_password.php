<?php
include 'config.php';
session_start();

$message = '';
$success = '';

if (isset($_POST['reset_password'])) {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $new_pass = $_POST['new_pass'];
    $confirm_pass = $_POST['confirm_pass'];

    // Check if email exists
    $check_user = mysqli_query($conn, "SELECT * FROM `users` WHERE email = '$email'");

    if (mysqli_num_rows($check_user) > 0) {
        if ($new_pass != $confirm_pass) {
            $message = 'Passwords do not match!';
        } elseif (strlen($new_pass) < 8) {
            $message = 'Password must be at least 8 characters long!';
        } else {
            // Using secure password_hash to match your new login.php
            $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE `users` SET password = '$hashed_pass' WHERE email = '$email'");
            $success = 'Password updated successfully!';
        }
    } else {
        $message = 'No account found with that email address.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Reset Password | Glowcare</title>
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

        .box {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
            box-sizing: border-box;
        }

        /* Positioning the Eye Icon */
        .password-wrapper {
            position: relative;
            width: 100%;
        }

        .password-wrapper i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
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
            margin-top: 12px;
            font-weight: bold;
        }

        .error-message {
            background: #ffe6e6;
            color: #f44336;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .success-message {
            background: #e6ffed;
            color: #28a745;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px;
            font-size: 14px;
        }
    </style>
</head>

<body>

    <section class="form-container">
        <form action="" method="post">
            <h3>Reset Password</h3>

            <?php if ($message): ?>
                <div class="error-message"><?= $message ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message"><?= $success ?></div>
            <?php endif; ?>

            <input type="email" name="email" placeholder="Registered email" class="box" required>

            <div class="password-wrapper">
                <input type="password" name="new_pass" id="new_pass" placeholder="New password" class="box" required>
                <i class="fas fa-eye" onclick="toggleVisibility('new_pass', this)"></i>
            </div>

            <div class="password-wrapper">
                <input type="password" name="confirm_pass" id="confirm_pass" placeholder="Confirm new password" class="box" required>
                <i class="fas fa-eye" onclick="toggleVisibility('confirm_pass', this)"></i>
            </div>

            <input type="submit" name="reset_password" value="Update Password" class="btn">

            <p style="margin-top:15px; font-size:14px;"><a href="login.php" style="color:#e84393; text-decoration:none;">Back to Login</a></p>
        </form>
    </section>

    <script>
        function toggleVisibility(inputId, eyeIcon) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                eyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = "password";
                eyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>

</html>