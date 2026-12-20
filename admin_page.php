<?php
@include 'config.php';
session_start();

/* ============================
   ADMIN AUTHENTICATION CHECK
   ============================ */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

/* =======================
   DASHBOARD DATA QUERIES
   ======================= */

/* Pending payments: orders not delivered yet */
$pending_query = mysqli_query(
    $conn,
    "SELECT IFNULL(SUM(total_price), 0) AS total 
     FROM orders 
     WHERE order_status != 'Delivered'"
);
$pending_amount = mysqli_fetch_assoc($pending_query)['total'];

/* Completed payments: orders delivered */
$completed_query = mysqli_query(
    $conn,
    "SELECT IFNULL(SUM(total_price), 0) AS total 
     FROM orders 
     WHERE order_status = 'Delivered'"
);
$completed_amount = mysqli_fetch_assoc($completed_query)['total'];

/* Total orders */
$order_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders");
$total_orders = mysqli_fetch_assoc($order_query)['total'];

/* Total products */
$product_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM products");
$total_products = mysqli_fetch_assoc($product_query)['total'];

/* Normal users */
$user_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE user_type = 'user'"
);
$normal_users = mysqli_fetch_assoc($user_query)['total'];

/* Total accounts */
$account_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$total_accounts = mysqli_fetch_assoc($account_query)['total'];

/* Categories */
$category_query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM categories");
$total_categories = mysqli_fetch_assoc($category_query)['total'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin_style.css">

    <style>
        /* ===== Dashboard Boxes ===== */
        .box-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .box {
            background: linear-gradient(145deg, #ffffff, #f1f3f6);
            border-radius: 16px;
            padding: 1.6rem 1.4rem;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08), inset 0 1px 0 rgba(255,255,255,0.7);
            transition: all 0.35s ease;
            position: relative;
            overflow: hidden;
        }

        .box::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            height: 5px;
            width: 100%;
            background: linear-gradient(90deg, #e84393, #ff7675);
        }

        .box:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 18px 40px rgba(232, 67, 147, 0.25);
        }

        .box h3 {
            font-size: 2.2rem;
            margin-bottom: 0.4rem;
            color: #e84393;
            font-weight: 600;
        }

        .box p {
            font-size: 1rem;
            color: #666;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .box .icon {
            font-size: 2.5rem;
            color: rgba(232, 67, 147, 0.2);
            position: absolute;
            bottom: 15px;
            right: 15px;
        }
    </style>
</head>
<body>

<?php @include 'admin_header.php'; ?>

<section class="dashboard">

    <h1 class="title">Dashboard</h1>

    <div class="box-container">

        <div class="box">
            <h3>Rs <?= number_format($pending_amount, 2) ?>/-</h3>
            <p>Total Pending</p>
            <i class="fas fa-hourglass-half icon"></i>
        </div>

        <div class="box">
            <h3>Rs <?= number_format($completed_amount, 2) ?>/-</h3>
            <p>Completed Payments</p>
            <i class="fas fa-check-circle icon"></i>
        </div>

        <div class="box">
            <h3><?= $total_orders ?></h3>
            <p>Orders Placed</p>
            <i class="fas fa-shopping-bag icon"></i>
        </div>

        <div class="box">
            <h3><?= $total_products ?></h3>
            <p>Products Added</p>
            <i class="fas fa-box-open icon"></i>
        </div>

        <div class="box">
            <h3><?= $normal_users ?></h3>
            <p>Normal Users</p>
            <i class="fas fa-users icon"></i>
        </div>

        <div class="box">
            <h3><?= $total_accounts ?></h3>
            <p>Total Accounts</p>
            <i class="fas fa-user-shield icon"></i>
        </div>

        <div class="box">
            <h3><?= $total_categories ?></h3>
            <p>Total Categories</p>
            <i class="fas fa-tags icon"></i>
        </div>

    </div>
</section>

<script src="js/admin_script.js"></script>

</body>
</html>
