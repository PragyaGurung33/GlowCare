<?php
@include 'config.php';
session_start();

$messages = []; // messages to show success/error

// Check if user is logged in
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit;
}

// Fetch logged-in user's info (only name and email)
$user_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name, email FROM users WHERE id='$user_id'"));

if (isset($_POST['send'])) {

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $number = mysqli_real_escape_string($conn, $_POST['number']); // user manually enters number
    $msg = mysqli_real_escape_string($conn, $_POST['message']);

    // Prevent duplicate messages
    $uid_sql = $user_id ? $user_id : "NULL";
    $select_message = mysqli_query($conn, "SELECT * FROM `message` 
        WHERE name='$name' AND email='$email' AND number='$number' AND message='$msg' 
        AND user_id " . ($user_id ? "=$user_id" : "IS NULL")) 
        or die('Query failed');

    if (mysqli_num_rows($select_message) > 0) {
        $messages[] = 'Message already sent!';
    } else {
        // Insert message
        mysqli_query($conn, "INSERT INTO `message` (user_id, name, email, number, message) 
            VALUES ($uid_sql, '$name', '$email', '$number', '$msg')") or die('Query failed');
        $messages[] = 'Message sent successfully!';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<style>
input[type=number]::-webkit-outer-spin-button,
input[type=number]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
.message_box {
    background: #e1f5fe;
    padding: 10px;
    margin: 10px 0;
    border-radius: 5px;
    color: #0277bd;
    text-align: center;
}
</style>
</head>
<body>

<?php @include 'header.php'; ?>

<!-- Display messages -->
<?php
if (!empty($messages)) {
    foreach ($messages as $msg) {
        echo "<div class='message_box'>$msg</div>";
    }
}
?>

<section class="contact">
    <form action="" method="POST">
        <h3>Get in touch!</h3>

        <!-- Autofill name and email from login info -->
        <input type="text" name="name" placeholder="Enter your name" class="box" required
               value="<?= htmlspecialchars($user_info['name'] ?? '') ?>">
        <input type="email" name="email" placeholder="Enter your email" class="box" required
               value="<?= htmlspecialchars($user_info['email'] ?? '') ?>">

        <!-- Number must be manually entered -->
        <input type="number" name="number" placeholder="Enter your number" class="box" required>

        <textarea name="message" class="box" placeholder="Enter your message" required cols="30" rows="10"></textarea>
        <input type="submit" value="Send Message" name="send" class="btn">
    </form>
</section>

<?php @include 'footer.php'; ?>
<script src="js/script.js"></script>
</body>
</html>