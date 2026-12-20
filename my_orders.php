<?php
@include 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    header('location:login.php');
    exit;
}

// Handle Order Cancellation
if (isset($_POST['cancel_order'])) {
    $order_id = intval($_POST['order_id']);
    $reason = isset($_POST['reason']) ? mysqli_real_escape_string($conn, $_POST['reason']) : 'Canceled by user';

    $update_query = "UPDATE `orders` SET order_status = 'Canceled', cancel_reason = '$reason' WHERE id = '$order_id' AND user_id = '$user_id'";

    if (mysqli_query($conn, $update_query)) {
        $message[] = 'Order canceled successfully!';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | GlowCare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --pink: #e84393;
            --red: #e74c3c;
            --green: #27ae60;
            --yellow: #f1c40f;
            --blue: #3498db;
        }

        .orders-section {
            padding: 50px 10%;
            background: #f9f9f9;
            min-height: 80vh;
        }

        .title {
            text-align: center;
            font-size: 3rem;
            margin-bottom: 30px;
            color: #333;
        }

        .order-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(32rem, 1fr));
            gap: 20px;
        }

        .order-box {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border-top: 5px solid var(--pink);
            position: relative;
            font-size: 1.4rem;
        }

        .view-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--blue);
            color: #fff;
            width: 35px;
            height: 35px;
            line-height: 35px;
            text-align: center;
            border-radius: 50%;
            transition: 0.3s;
        }

        .view-btn:hover {
            transform: scale(1.1);
            background: #2980b9;
        }

        .status-label {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 5px;
            font-weight: bold;
            margin-bottom: 10px;
            text-transform: uppercase;
            font-size: 1.1rem;
        }

        .pending {
            background: #fff9e6;
            color: var(--yellow);
        }

        .delivered {
            background: #eafaf1;
            color: var(--green);
        }

        .canceled {
            background: #fdedec;
            color: var(--red);
        }

        .order-box p {
            margin-bottom: 5px;
            color: #666;
        }

        .order-box span {
            color: var(--pink);
            font-weight: bold;
        }

        .btn-cancel {
            background: var(--red);
            color: #fff;
            padding: 7px 12px;
            border-radius: 5px;
            cursor: pointer;
            border: none;
        }
    </style>
</head>

<body>

    <?php include 'header.php'; ?>

    <section class="orders-section">
        <h1 class="title">My Orders</h1>
        <div class="order-container">
            <?php
            $order_query = mysqli_query($conn, "SELECT * FROM `orders` WHERE user_id = '$user_id' ORDER BY order_date DESC");
            if (mysqli_num_rows($order_query) > 0) {
                while ($fetch_orders = mysqli_fetch_assoc($order_query)) {
                    $status = strtolower($fetch_orders['order_status']);
            ?>
                    <div class="order-box">
                        <a href="order_details.php?id=<?= $fetch_orders['id']; ?>" class="view-btn" title="View Details"><i class="fas fa-eye"></i></a>
                        <div class="status-label <?= $status; ?>"><?= $fetch_orders['order_status']; ?></div>
                        <p>Order ID: <span>#<?= $fetch_orders['id']; ?></span></p>
                        <p>Date: <span><?= date('d-M-Y', strtotime($fetch_orders['order_date'])); ?></span></p>
                        <p>Total: <span>Rs. <?= number_format($fetch_orders['total_price'], 2); ?></span></p>
                    </div>
            <?php
                }
            } else {
                echo '<p class="empty">No orders placed yet!</p>';
            }
            ?>
        </div>
    </section>

</body>

</html>