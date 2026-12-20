<?php
@include 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit;
}

$order_id = intval($_GET['id'] ?? 0);

/* --- 1. PROCESS CANCELLATION --- */
if (isset($_POST['submit_cancel'])) {
    $reason = mysqli_real_escape_string($conn, $_POST['cancel_reason']);
    
    // Final check to ensure it's still in a cancelable state
    $check = mysqli_query($conn, "SELECT order_status FROM `orders` WHERE id = '$order_id' AND user_id = '$user_id'");
    $fetch_check = mysqli_fetch_assoc($check);

    if ($fetch_check && ($fetch_check['order_status'] == 'Pending' || $fetch_check['order_status'] == 'Processing')) {
        mysqli_query($conn, "UPDATE `orders` SET order_status = 'Canceled', cancel_reason = '$reason' WHERE id = '$order_id'");
        $message = "Order canceled successfully.";
    }
}

/* --- 2. FETCH ORDER DATA --- */
$order_query = mysqli_query($conn, "SELECT * FROM `orders` WHERE id = '$order_id' AND user_id = '$user_id'");
$order = mysqli_fetch_assoc($order_query);

if (!$order) {
    die("<div style='text-align:center; padding:50px;'><h2>Order Not Found</h2><a href='my_orders.php'>Back to Orders</a></div>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Summary #<?= $order_id ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .details-container { max-width: 800px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); font-size: 1.4rem; }
        .header-flex { display: flex; justify-content: space-between; border-bottom: 2px solid #e84393; padding-bottom: 10px; margin-bottom: 20px; align-items: center;}
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f8f8f8; padding: 12px; text-align: left; border-bottom: 2px solid #eee; }
        td { padding: 12px; border-bottom: 1px solid #eee; }
        .total-row { font-size: 2rem; text-align: right; color: #e84393; font-weight: bold; margin-top: 20px; }
        .status-badge { background: #e84393; color: #fff; padding: 5px 15px; border-radius: 20px; font-size: 1.2rem; font-weight: bold; text-transform: uppercase; }
        
        .cancel-section { background: #fff0f6; padding: 20px; border-radius: 8px; margin-top: 30px; border: 1px solid #ffccd5; }
        textarea { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; height: 80px; font-family: inherit; resize: none; }
        .btn-submit { background: #e84393; color: #fff; border: none; padding: 12px; border-radius: 5px; cursor: pointer; font-weight: bold; width: 100%; }
        .msg { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 15px; }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="details-container">
    <?php if(isset($message)) echo "<div class='msg'>$message</div>"; ?>

    <div class="header-flex">
        <h2 style="margin:0;">Order #<?= $order_id ?></h2>
        <span class="status-badge"><?= $order['order_status'] ?></span>
    </div>

    <div class="info-grid">
        <div>
            <strong>Delivery Address:</strong><br>
            <?= htmlspecialchars($order['receiver_name']) ?><br>
            <?= nl2br(htmlspecialchars($order['delivery_address'])) ?>
        </div>
        <div style="text-align: right;">
            <strong>Order Date:</strong> <?= date('d M Y', strtotime($order['order_date'])) ?><br>
            <strong>Payment Method:</strong> <?= $order['payment_status'] ?>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Qty</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $items = mysqli_query($conn, "SELECT oi.*, p.product_name FROM `order_items` oi JOIN `products` p ON oi.product_id = p.product_id WHERE oi.order_id = '$order_id'");
            while ($row = mysqli_fetch_assoc($items)):
            ?>
                <tr>
                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                    <td>Rs. <?= number_format($row['price']) ?></td>
                    <td>x<?= $row['quantity'] ?></td>
                    <td>Rs. <?= number_format($row['price'] * $row['quantity']) ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="total-row">Grand Total: Rs. <?= number_format($order['total_price']) ?>/-</div>

    <?php 
    $current_status = $order['order_status'];
    if ($current_status == 'Pending' || $current_status == 'Processing'): 
    ?>
        <div class="cancel-section">
            <h4 style="margin:0;">Cancel Order</h4>
            <p style="font-size: 1.2rem; color: #666; margin: 5px 0;">Please provide a reason before canceling.</p>
            <form method="POST">
                <textarea name="cancel_reason" placeholder="Type your reason here..." required></textarea>
                <button type="submit" name="submit_cancel" class="btn-submit" onclick="return confirm('Are you sure you want to cancel this order?')">Cancel Order Now</button>
            </form>
        </div>
    <?php endif; ?>

    <div style="text-align: center; margin-top: 30px;">
        <a href="my_orders.php" style="color: #666; text-decoration: none;"><i class="fas fa-arrow-left"></i> Back to My Orders</a>
    </div>
</div>

</body>
</html>