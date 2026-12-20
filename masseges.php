<?php
@include 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    header('location:login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>My Messages | GlowCare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .msg-section {
            padding: 50px 10%;
            background: #f9f9f9;
            min-height: 80vh;
        }

        .msg-container {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 1.4rem;
        }

        thead {
            background: #e84393;
            color: #fff;
        }

        th,
        td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .status-waiting {
            color: #999;
            font-style: italic;
            font-size: 1.2rem;
        }

        .admin-msg {
            color: #d63384;
            font-weight: 500;
            background: #fff0f5;
            padding: 10px;
            border-radius: 5px;
            display: inline-block;
            margin-top: 5px;
        }

        .title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: #333;
        }

        .btn-back {
            display: inline-block;
            margin-bottom: 15px;
            color: #e84393;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <?php include 'header.php'; ?>

    <section class="msg-section">
        <a href="shop.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Shop</a>
        <h1 class="title">Your Inquiry History</h1>

        <div class="msg-container">
            <table>
                <thead>
                    <tr>
                        <th width="40%">My Message</th>
                        <th width="60%">Admin Response</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $select_msgs = mysqli_query($conn, "SELECT * FROM `message` WHERE user_id = '$user_id' ORDER BY id DESC");
                    if (mysqli_num_rows($select_msgs) > 0) {
                        while ($fetch_msg = mysqli_fetch_assoc($select_msgs)) {
                    ?>
                            <tr>
                                <td><?= htmlspecialchars($fetch_msg['message']); ?></td>
                                <td>
                                    <?php if (!empty($fetch_msg['admin_reply'])): ?>
                                        <div class="admin-msg">
                                            <i class="fas fa-comment-dots"></i> <?= htmlspecialchars($fetch_msg['admin_reply']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="status-waiting"><i class="fas fa-clock"></i> Waiting for reply...</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                    <?php
                        }
                    } else {
                        echo '<tr><td colspan="2" style="text-align:center; padding:50px;">No messages sent yet.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php include 'footer.php'; ?>

</body>

</html>