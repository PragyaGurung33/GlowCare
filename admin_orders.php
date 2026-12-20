<?php
@include 'config.php';
session_start();


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = [];

/*UPDATE ORDER STATUS */
if (isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = mysqli_real_escape_string($conn, $_POST['order_status']);

    // Fetch current status to check if it's already locked
    $check_query = mysqli_query($conn, "SELECT order_status FROM `orders` WHERE id='$order_id'");
    $current_order = mysqli_fetch_assoc($check_query);

    if ($current_order) {
        $old_status = strtolower($current_order['order_status']);

        // If already Delivered or Cancelled, prevent updates
        if ($old_status == 'delivered' || $old_status == 'cancelled' || $old_status == 'canceled') {
            $message[] = 'Order is finalized. Status cannot be changed anymore.';
        } else {
            mysqli_query($conn, "UPDATE `orders` SET order_status='$status' WHERE id='$order_id'") or die('query failed');
            $message[] = 'Order status updated successfully!';
        }
    }
}

/*DELETE SINGLE ORDER */
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    // Delete linked items first due to foreign key constraints
    mysqli_query($conn, "DELETE FROM `order_items` WHERE order_id='$delete_id'") or die('query failed');
    mysqli_query($conn, "DELETE FROM `orders` WHERE id='$delete_id'") or die('query failed');
    header('location:admin_orders.php');
}

/* ================= DELETE ALL ORDERS ================= */
if (isset($_POST['delete_all_orders'])) {
    mysqli_query($conn, "DELETE FROM `order_items`") or die('query failed');
    mysqli_query($conn, "DELETE FROM `orders`") or die('query failed');
    $message[] = 'All order records have been cleared.';
}

/* ================= FETCH ORDERS ================= */
$orders_query = mysqli_query($conn, "
    SELECT o.*, u.name AS user_name 
    FROM `orders` o 
    JOIN `users` u ON o.user_id = u.id 
    ORDER BY o.order_date DESC
") or die('query failed');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Orders | Admin GlowCare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin_style.css">
    <style>
        .orders-section {
            padding: 20px;
            background: #f0f2f5;
            min-height: 100vh;
        }

        .heading {
            text-align: center;
            margin-bottom: 20px;
            font-size: 2.5rem;
            color: #333;
            text-transform: uppercase;
        }

        .top-bar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
            padding: 0 5%;
        }

        .btn-delete-all {
            background: #e74c3c;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.4rem;
        }

        .table-container {
            width: 95%;
            margin: 0 auto;
            background: #fff;
            border-radius: 8px;
            overflow-x: auto;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        th {
            background: #e84393;
            color: #fff;
            padding: 15px;
            font-size: 1.4rem;
            text-align: left;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            font-size: 1.3rem;
            vertical-align: top;
        }

        .status-select {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #ddd;
            width: 130px;
        }

        .btn-save {
            background: #27ae60;
            color: #fff;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 5px;
        }

        .row-finalized {
            background-color: #f9f9f9;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 1.1rem;
            font-weight: bold;
        }

        .delivered-badge {
            background: #eafaf1;
            color: #27ae60;
        }

        .cancelled-badge {
            background: #fdedec;
            color: #e74c3c;
        }

        .cancel-reason {
            display: block;
            margin-top: 8px;
            font-size: 1.1rem;
            color: #c0392b;
            max-width: 200px;
        }

        .action-btns a {
            font-size: 1.8rem;
            margin: 0 10px;
        }

        .view-icon {
            color: #3498db;
        }

        .delete-icon {
            color: #e74c3c;
        }

        .msg {
            background: #fff;
            padding: 10px;
            text-align: center;
            border-left: 5px solid #e84393;
            margin: 10px 5%;
            font-size: 1.5rem;
        }
    </style>
</head>

<body>

    <?php @include 'admin_header.php'; ?>

    <section class="orders-section">
        <h1 class="heading">Customer Orders</h1>

        <?php
        if (!empty($message)) {
            foreach ($message as $msg) {
                echo '<div class="msg">' . $msg . ' <i class="fas fa-times" onclick="this.parentElement.remove();"></i></div>';
            }
        }
        ?>

        <div class="top-bar">
            <form action="" method="POST" onsubmit="return confirm('Delete ALL orders? This cannot be undone.');">
                <button type="submit" name="delete_all_orders" class="btn-delete-all"><i class="fas fa-trash-alt"></i> Delete All History</button>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>

                        <th>Customer</th>
                        <th>Order Date</th>
                        <th>Address</th>
                        <th>Total Price</th>
                        <th>Status </th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (mysqli_num_rows($orders_query) > 0) {
                        while ($fetch_orders = mysqli_fetch_assoc($orders_query)) {
                            $current_status = $fetch_orders['order_status'];
                            $is_finalized = in_array(strtolower($current_status), ['delivered', 'cancelled', 'canceled']);
                    ?>
                            <tr class=<?= $is_finalized ? 'row-finalized' : ''; ?>>

                                <td>
                                    <strong><?= htmlspecialchars($fetch_orders['user_name']); ?></strong><br>
                                    <small><?= $fetch_orders['payment_status']; ?></small>
                                </td>
                                <td><?= date('d-M-Y', strtotime($fetch_orders['order_date'])); ?></td>
                                <td><small><?= htmlspecialchars($fetch_orders['delivery_address']); ?></small></td>
                                <td><strong>Rs. <?= number_format($fetch_orders['total_price']); ?></strong></td>

                                <td>
                                    <form action="" method="POST">
                                        <input type="hidden" name="order_id" value="<?= $fetch_orders['id']; ?>">

                                        <?php if ($is_finalized): ?>
                                            <span class="badge <?= strtolower($current_status) == 'delivered' ? 'delivered-badge' : 'cancelled-badge'; ?>">
                                                <?= strtoupper($current_status); ?>
                                            </span>
                                            <?php if (!empty($fetch_orders['cancel_reason'])): ?>
                                                <span class="cancel-reason"><?= htmlspecialchars($fetch_orders['cancel_reason']); ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <select name="order_status" class="status-select">
                                                <option value="Pending" <?= $current_status == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="Processing" <?= $current_status == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                                <option value="Delivered" <?= $current_status == 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                                                <option value="Cancelled" <?= $current_status == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                            <button type="submit" name="update_status" class="btn-save" title="Update Status">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>

                                <td class="action-btns">
                                    <a href="admin_order_details.php?order_id=<?= $fetch_orders['id']; ?>" class="view-icon" title="View Items"><i class="fas fa-eye"></i></a>
                                    <a href="admin_orders.php?delete=<?= $fetch_orders['id']; ?>" class="delete-icon" onclick="return confirm('Delete this order?');" title="Delete Permanent"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                    <?php
                        }
                    } else {
                        echo '<tr><td colspan="7" style="text-align:center; padding:50px; font-size:2rem;">No orders placed yet.</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </section>

</body>

</html>