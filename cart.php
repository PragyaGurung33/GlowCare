<?php
include 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('location:login.php');
    exit();
}
$user_id = $_SESSION['user_id'];

/* --- 1. INTEGRATED AJAX LOGIC --- */
if (isset($_POST['update_cart_ajax'])) {
    $cart_id = mysqli_real_escape_string($conn, $_POST['cart_id']);
    $new_qty = mysqli_real_escape_string($conn, $_POST['quantity']);

    $query = "UPDATE `cart` SET quantity = '$new_qty' WHERE id = '$cart_id' AND user_id = '$user_id'";
    if (mysqli_query($conn, $query)) {
        echo "success";
    } else {
        echo "error";
    }
    exit();
}

/* --- 2. DELETE LOGIC --- */
if (isset($_GET['delete'])) {
    $delete_id = mysqli_real_escape_string($conn, $_GET['delete']);
    mysqli_query($conn, "DELETE FROM `cart` WHERE id = '$delete_id' AND user_id = '$user_id'");
    header('location:cart.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Your Cart | Glowcare</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        #cart-page-content {
            padding: 50px 0;
            background: #f9f9f9;
            min-height: 100vh;
        }

        .cart-wrapper {
            max-width: 1200px;
            margin: auto;
            padding: 20px;
        }

        .cart-table {
            width: 100%;
            background: #fff;
            border-collapse: collapse;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .cart-table th {
            background: #e84393;
            color: #fff;
            padding: 15px;
            text-align: left;
            font-size: 16px;
        }

        .cart-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .qty-box {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .qty-box input {
            width: 50px;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        /* The Update Button Style */
        .update-btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 6px 10px;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
        }

        .update-btn:hover {
            background: #2980b9;
        }

        .update-btn i.spinning {
            animation: fa-spin 1s infinite linear;
        }

        .grand-total {
            text-align: right;
            font-size: 24px;
            font-weight: bold;
            margin-top: 20px;
            color: #333;
        }

        .grand-total span {
            color: #e84393;
        }

        .cart-footer {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }

        .checkout-btn {
            background: #e84393;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }

        @keyframes fa-spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>

    <?php include 'header.php'; ?>

    <div id="cart-page-content">
        <div class="cart-wrapper">
            <h1 style="text-align: center; margin-bottom: 30px; font-size: 32px;">Shopping Cart</h1>

            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grand_total = 0;
                    $select_cart = mysqli_query($conn, "SELECT * FROM `cart` WHERE user_id = '$user_id'");
                    if (mysqli_num_rows($select_cart) > 0) {
                        while ($fetch_cart = mysqli_fetch_assoc($select_cart)) {
                            $sub_total = ($fetch_cart['price'] * $fetch_cart['quantity']);
                            $grand_total += $sub_total;
                    ?>
                            <tr class="cart-row">
                                <td>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <img src="uploaded_img/<?php echo $fetch_cart['image']; ?>" width="70">
                                        <span><?php echo $fetch_cart['name']; ?></span>
                                    </div>
                                </td>
                                <td>Rs. <span class="product-price"><?php echo (int)$fetch_cart['price']; ?></span></td>
                                <td>
                                    <div class="qty-box">
                                        <input type="number" class="item-qty" min="1" value="<?php echo $fetch_cart['quantity']; ?>">
                                        <button type="button" class="update-btn ajax-save-btn" data-id="<?php echo $fetch_cart['id']; ?>">
                                            <i class="fas fa-sync"></i>
                                        </button>
                                    </div>
                                </td>
                                <td>Rs. <span class="sub-total"><?php echo number_format($sub_total); ?></span></td>
                                <td>
                                    <a href="cart.php?delete=<?php echo $fetch_cart['id']; ?>" style="color: #e74c3c;" onclick="return confirm('Remove item?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                    <?php
                        }
                    } else {
                        echo '<tr><td colspan="5" style="text-align:center; padding: 50px;">Your cart is empty</td></tr>';
                    }
                    ?>
                </tbody>
            </table>

            <?php if ($grand_total > 0): ?>
                <div class="grand-total">
                    Grand Total: Rs. <span id="grand-total-val"><?php echo number_format($grand_total); ?></span>/-
                </div>

                <div class="cart-footer">
                    <a href="shop.php" style="color: #666; text-decoration: none;"><i class="fas fa-arrow-left"></i> Continue Shopping</a>
                    <a href="checkout.php" class="checkout-btn">Proceed to Checkout</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        $(document).ready(function() {
            $('.ajax-save-btn').on('click', function() {
                var btn = $(this);
                var icon = btn.find('i');
                var cartId = btn.data('id');
                var row = btn.closest('.cart-row');
                var newQty = row.find('.item-qty').val();
                var price = parseFloat(row.find('.product-price').text());

                if (newQty < 1 || newQty == "") return;

                // Add spinning effect to the icon
                icon.addClass('spinning');

                $.ajax({
                    url: 'cart.php',
                    method: 'POST',
                    data: {
                        update_cart_ajax: true,
                        cart_id: cartId,
                        quantity: newQty
                    },
                    success: function(response) {
                        icon.removeClass('spinning');
                        if (response.trim() == "success") {
                            // Update the row total
                            var newSubTotal = price * newQty;
                            row.find('.sub-total').text(newSubTotal.toLocaleString());

                            // Update grand total
                            calculateGrandTotal();

                            // Brief green feedback
                            btn.css('background', '#2ecc71');
                            setTimeout(() => {
                                btn.css('background', '#3498db');
                            }, 1000);
                        }
                    }
                });
            });

            function calculateGrandTotal() {
                var total = 0;
                $('.sub-total').each(function() {
                    var val = $(this).text().replace(/,/g, '');
                    total += parseFloat(val);
                });
                $('#grand-total-val').text(total.toLocaleString());
            }
        });
    </script>

</body>

</html>