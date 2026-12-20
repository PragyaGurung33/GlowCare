<?php

session_start();

require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$order_id = (int)($_GET['id'] ?? 0);

$payment = $_GET['paid'] ?? '';

if (!$order_id) {
    header("Location: index.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| GET ORDER
|--------------------------------------------------------------------------
*/

$order_query = mysqli_query(
    $conn,
    "SELECT *
     FROM orders
     WHERE id='$order_id'
     AND user_id='$user_id'
     LIMIT 1"
);

if (!$order_query || mysqli_num_rows($order_query) == 0) {

    die("Order not found.");
}

$order = mysqli_fetch_assoc($order_query);

/*
|--------------------------------------------------------------------------
| GET ORDER ITEMS
|--------------------------------------------------------------------------
*/

$items_query = mysqli_query(
    $conn,
    "SELECT
        oi.*,
        p.product_name
     FROM order_items oi
     LEFT JOIN products p
        ON oi.product_id = p.product_id
     WHERE oi.order_id='$order_id'"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Order Successful - GlowCare</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
    >

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        .success-container {

            width: 90%;

            max-width: 850px;

            margin: 4rem auto;

            padding: 3rem;

            background: #fff;

            box-shadow:
                0 5px 20px rgba(0,0,0,.1);

            border-radius: 12px;

            text-align: center;
        }

        .success-icon {

            font-size: 5rem;

            color: #e84393;

            margin-bottom: 1rem;
        }

        .success-container h1 {

            font-size: 3rem;

            margin-bottom: 1rem;
        }

        .success-container p {

            font-size: 1.6rem;

            margin: 10px 0;
        }

        .order-info {

            margin-top: 2rem;

            text-align: left;

            border-top: 1px solid #ddd;

            padding-top: 2rem;
        }

        .order-info p {

            font-size: 1.5rem;
        }

        .order-items {

            width: 100%;

            border-collapse: collapse;

            margin-top: 2rem;
        }

        .order-items th,
        .order-items td {

            padding: 12px;

            border: 1px solid #ddd;

            font-size: 1.4rem;

            text-align: center;
        }

        .order-items th {

            color: #e84393;

            background: #f9f9f9;
        }

        .buttons {

            margin-top: 2rem;
        }

        .buttons a {

            display: inline-block;

            padding: 12px 25px;

            margin: 5px;

            background: #e84393;

            color: white;

            text-decoration: none;

            border-radius: 5px;

            font-size: 1.5rem;
        }

        .buttons a:hover {

            background: #d63384;
        }

    </style>

</head>

<body>

<?php @include 'header.php'; ?>

<div class="success-container">

    <div class="success-icon">

        <i class="fas fa-check-circle"></i>

    </div>

    <h1>
        Order Successful!
    </h1>

    <?php if ($payment === 'esewa'): ?>

        <p>
            Your eSewa payment was successful.
        </p>

    <?php else: ?>

        <p>
            Your order has been placed successfully.
        </p>

    <?php endif; ?>

    <div class="order-info">

        <p>
            <strong>Order ID:</strong>
            #<?= $order_id; ?>
        </p>

        <p>
            <strong>Total:</strong>
            Rs.<?= number_format(
                $order['total_price'],
                2
            ); ?> /-
        </p>

        <p>
            <strong>Payment:</strong>
            <?= htmlspecialchars(
                $order['payment_status']
            ); ?>
        </p>

        <p>
            <strong>Order Status:</strong>
            <?= htmlspecialchars(
                $order['order_status']
            ); ?>
        </p>

        <p>
            <strong>Receiver:</strong>
            <?= htmlspecialchars(
                $order['receiver_name']
            ); ?>
        </p>

        <p>
            <strong>Delivery Address:</strong>
            <?= htmlspecialchars(
                $order['delivery_address']
            ); ?>
        </p>

    </div>

    <table class="order-items">

        <tr>

            <th>Product</th>

            <th>Price</th>

            <th>Quantity</th>

            <th>Subtotal</th>

        </tr>

        <?php while (
            $item =
            mysqli_fetch_assoc($items_query)
        ): ?>

            <?php

            $subtotal =
                $item['price'] *
                $item['quantity'];

            ?>

            <tr>

                <td>
                    <?= htmlspecialchars(
                        $item['product_name']
                    ); ?>
                </td>

                <td>
                    Rs.<?= number_format(
                        $item['price'],
                        2
                    ); ?>
                </td>

                <td>
                    <?= $item['quantity']; ?>
                </td>

                <td>
                    Rs.<?= number_format(
                        $subtotal,
                        2
                    ); ?>
                </td>

            </tr>

        <?php endwhile; ?>

    </table>

    <div class="buttons">

        <a href="shop.php">
            Continue Shopping
        </a>

        <a href="my_orders.php">
            My Orders
        </a>

    </div>

</div>

<?php @include 'footer.php'; ?>

</body>

</html>