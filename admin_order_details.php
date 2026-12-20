<?php
@include 'config.php';
session_start();

/* ADMIN AUTH CHECK */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    header('Location: admin_orders.php');
    exit;
}

// Fetch Order and User Info
$order_query = mysqli_query($conn, "SELECT o.*, u.name as user_name, u.email as user_email FROM `orders` o JOIN `users` u ON o.user_id = u.id WHERE o.id = '$order_id'");
$order_data = mysqli_fetch_assoc($order_query);

// Fetch Items in this Order
$items_query = mysqli_query($conn, "SELECT oi.*, p.product_name, p.product_image FROM `order_items` oi JOIN `products` p ON oi.product_id = p.product_id WHERE oi.order_id = '$order_id'");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Order Details #<?= $order_id; ?></title>
    <link rel="stylesheet" href="css/admin_style.css">
    <style>
        .details-container {
            padding: 20px;
            max-width: 900px;
            margin: 0 auto;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .info-card h3 {
            border-bottom: 2px solid #e84393;
            padding-bottom: 10px;
            margin-bottom: 10px;
            color: #e84393;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
        }

        th,
        td {
            padding: 12px;
            border: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #f8f9fa;
            color: #333;
        }

        .product-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }
    </style>
</head>

<body>

    <?php @include 'admin_header.php'; ?>

    <div class="details-container">
        <a href="admin_orders.php" style="text-decoration: none; color: #e84393; font-weight: bold;">← Back to Orders</a>
        <h2 style="margin: 20px 0;">Order Details #<?= $order_id; ?></h2>

        <div class="info-grid">
            <div class="info-card">
                <h3>Customer Info</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($order_data['user_name']); ?></p>
                <p><strong>Receiver:</strong> <?= htmlspecialchars($order_data['receiver_name']); ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($order_data['user_email']); ?></p>
            </div>
            <div class="info-card">
                <h3>Shipping Info</h3>
                <p><strong>Address:</strong> <?= htmlspecialchars($order_data['delivery_address']); ?></p>
                <p><strong>Status:</strong> <?= $order_data['order_status']; ?></p>
                <p><strong>Date:</strong> <?= $order_data['order_date']; ?></p>
            </div>
        </div>

        <div class="info-card">
            <h3>Items Ordered</h3>
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($item = mysqli_fetch_assoc($items_query)): ?>
                        <tr>
                            <td><img src="uploaded_img/<?= $item['product_image']; ?>" class="product-img"></td>
                            <td><?= htmlspecialchars($item['product_name']); ?></td>
                            <td>Rs <?= number_format($item['price'], 2); ?></td>
                            <td>x <?= $item['quantity']; ?></td>
                            <td>Rs <?= number_format($item['price'] * $item['quantity'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    <tr>
                        <td colspan="4" style="text-align: right; font-weight: bold;">Total Amount:</td>
                        <td style="color: #e84393; font-weight: bold; font-size: 1.2rem;">Rs <?= number_format($order_data['total_price'], 2); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</body>

</html>