<?php

session_start();

@include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| ERROR MESSAGES FROM eSEWA
|--------------------------------------------------------------------------
*/

if (isset($_GET['error'])) {

    switch ($_GET['error']) {

        case 'cancelled':
            $error = "Payment was cancelled.";
            break;

        case 'payment':
            $error = $_GET['msg'] ??
                "Payment verification failed.";
            break;

        case 'network':
            $error = "Unable to verify payment. Please try again.";
            break;

        case 'esewa_unavailable':
            $error = "eSewa is temporarily unavailable. Please try again.";
            break;

        case 'mismatch':
            $error = "Payment amount mismatch detected.";
            break;

        case 'details':
            $error = "Please fill all delivery details.";
            break;

        case 'empty_cart':
            $error = "Your cart is empty.";
            break;

        case 'invalid_payment':
            $error = "Invalid payment method.";
            break;

        default:
            $error = "Something went wrong.";
            break;
    }
}

/*
|--------------------------------------------------------------------------
| CASH ON DELIVERY
|--------------------------------------------------------------------------
*/

if (
    isset($_POST['confirm_checkout']) &&
    ($_POST['payment_method'] ?? '') === 'Cash on Delivery'
) {

    $receiver_name = mysqli_real_escape_string(
        $conn,
        trim($_POST['receiver_name'] ?? '')
    );

    $delivery_address = mysqli_real_escape_string(
        $conn,
        trim($_POST['delivery_address'] ?? '')
    );

    if (
        empty($receiver_name) ||
        empty($delivery_address)
    ) {

        $error = "Please fill all delivery details.";

    } else {

        $cart_q = mysqli_query(
            $conn,
            "SELECT * FROM cart WHERE user_id='$user_id'"
        );

        if (!$cart_q || mysqli_num_rows($cart_q) == 0) {

            $error = "Your cart is empty.";

        } else {

            $grand_total = 0;
            $cart_items = [];
            $stock_error = false;

            while ($cart_item = mysqli_fetch_assoc($cart_q)) {

                $pid = (int)$cart_item['pid'];
                $quantity = (int)$cart_item['quantity'];
                $price = (float)$cart_item['price'];

                $product_q = mysqli_query(
                    $conn,
                    "SELECT product_id, product_name, stock
                     FROM products
                     WHERE product_id='$pid'"
                );

                $product = mysqli_fetch_assoc($product_q);

                if (!$product) {
                    $error = "Product not found.";
                    $stock_error = true;
                    break;
                }

                if ($quantity > (int)$product['stock']) {

                    $error =
                        "Not enough stock for " .
                        $product['product_name'];

                    $stock_error = true;
                    break;
                }

                $grand_total +=
                    $price * $quantity;

                $cart_items[] = [
                    'product_id' => $pid,
                    'quantity'   => $quantity,
                    'price'      => $price
                ];
            }

            if (!$stock_error) {

                /*
                |--------------------------------------------------------------------------
                | CREATE COD ORDER
                |--------------------------------------------------------------------------
                */

                $insert_order = mysqli_query(
                    $conn,
                    "INSERT INTO orders
                    (
                        user_id,
                        total_price,
                        order_date,
                        payment_status,
                        order_status,
                        receiver_name,
                        delivery_address
                    )
                    VALUES
                    (
                        '$user_id',
                        '$grand_total',
                        NOW(),
                        'Cash on Delivery',
                        'Pending',
                        '$receiver_name',
                        '$delivery_address'
                    )"
                );

                if (!$insert_order) {

                    $error =
                        "Order creation failed: " .
                        mysqli_error($conn);

                } else {

                    $order_id = mysqli_insert_id($conn);

                    /*
                    |--------------------------------------------------------------------------
                    | INSERT ORDER ITEMS
                    |--------------------------------------------------------------------------
                    */

                    foreach ($cart_items as $item) {

                        mysqli_query(
                            $conn,
                            "INSERT INTO order_items
                            (
                                order_id,
                                product_id,
                                price,
                                quantity
                            )
                            VALUES
                            (
                                '$order_id',
                                '{$item['product_id']}',
                                '{$item['price']}',
                                '{$item['quantity']}'
                            )"
                        );

                        /*
                        | Reduce stock
                        */

                        mysqli_query(
                            $conn,
                            "UPDATE products
                             SET stock = stock - {$item['quantity']}
                             WHERE product_id='{$item['product_id']}'"
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | CLEAR CART
                    |--------------------------------------------------------------------------
                    */

                    mysqli_query(
                        $conn,
                        "DELETE FROM cart
                         WHERE user_id='$user_id'"
                    );

                    header(
                        "Location: order_success.php?id=$order_id&paid=cod"
                    );

                    exit;
                }
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| GET CART FOR DISPLAY
|--------------------------------------------------------------------------
*/

$cart_q = mysqli_query(
    $conn,
    "SELECT * FROM cart WHERE user_id='$user_id'"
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

    <title>Checkout - GlowCare</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
    >

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <style>

        section.checkout {

            width: 95%;
            max-width: 900px;

            margin: 2rem auto;

            padding: 1.5rem;

            background: #f5f5f5;

            border-radius: 10px;
        }

        section.checkout h1 {

            text-align: center;

            font-size: 2.5rem;

            margin-bottom: 2rem;
        }

        section.checkout table {

            width: 100%;

            border-collapse: collapse;

            margin-bottom: 2rem;
        }

        section.checkout table th,
        section.checkout table td {

            padding: 12px;

            border: 1px solid #ccc;

            text-align: center;

            font-size: 1.5rem;
        }

        section.checkout table th {

            background: #fff;

            color: #e84393;

            font-weight: 600;
        }

        .grand-total {

            text-align: right;

            font-size: 2rem;

            font-weight: 600;

            margin-bottom: 2rem;
        }

        form.payment {

            width: 100%;

            max-width: 500px;

            margin: 0 auto;

            display: flex;

            flex-direction: column;

            gap: 1rem;
        }

        form.payment input,
        form.payment select {

            font-size: 1.5rem;

            padding: 10px;

            border-radius: 5px;

            border: 1px solid #ccc;

            width: 100%;

            box-sizing: border-box;
        }

        .btn {

            background: #e84393;

            color: white;

            font-size: 1.8rem;

            padding: 12px 0;

            border: none;

            border-radius: 5px;

            cursor: pointer;
        }

        .btn:hover {

            background: #d63384;
        }

        .message {

            text-align: center;

            font-size: 1.6rem;

            color: green;

            margin-bottom: 1rem;
        }

        .error {

            text-align: center;

            font-size: 1.6rem;

            color: red;

            margin-bottom: 1rem;
        }

        .empty {

            text-align: center;

            font-size: 1.8rem;

            color: #888;
        }

        #esewaNotice {

            display: none;

            text-align: center;

            color: #555;

            font-size: 1.3rem;

            margin-top: 5px;
        }

    </style>

</head>

<body>

<?php @include 'header.php'; ?>

<section class="checkout">

    <h1>Checkout</h1>

    <?php if ($error): ?>

        <p class="error">
            <?= htmlspecialchars($error); ?>
        </p>

    <?php endif; ?>

    <?php if ($message): ?>

        <p class="message">
            <?= htmlspecialchars($message); ?>
        </p>

    <?php endif; ?>

    <?php

    if ($cart_q && mysqli_num_rows($cart_q) > 0):

        $grand_total = 0;

    ?>

        <table>

            <tr>

                <th>Product</th>

                <th>Price</th>

                <th>Quantity</th>

                <th>Subtotal</th>

            </tr>

            <?php while ($cart_item = mysqli_fetch_assoc($cart_q)): ?>

                <?php

                $pid = (int)$cart_item['pid'];

                $product_q = mysqli_query(
                    $conn,
                    "SELECT *
                     FROM products
                     WHERE product_id='$pid'"
                );

                $product = mysqli_fetch_assoc($product_q);

                $price = (float)$cart_item['price'];

                $quantity = (int)$cart_item['quantity'];

                $subtotal = $price * $quantity;

                $grand_total += $subtotal;

                ?>

                <tr>

                    <td>
                        <?= htmlspecialchars(
                            $product['product_name']
                        ); ?>
                    </td>

                    <td>
                        Rs.<?= number_format($price, 2); ?>/-
                    </td>

                    <td>
                        <?= $quantity; ?>
                    </td>

                    <td>
                        Rs.<?= number_format($subtotal, 2); ?>/-
                    </td>

                </tr>

            <?php endwhile; ?>

        </table>

        <p class="grand-total">

            Grand Total:
            Rs.<?= number_format($grand_total, 2); ?>/-

        </p>

        <!--
        ============================================================
        IMPORTANT:
        One form handles BOTH COD and eSewa.
        ============================================================
        -->

        <form
            method="POST"
            class="payment"
            id="checkoutForm"
        >

            <input
                type="text"
                name="receiver_name"
                placeholder="Receiver's Name"
                required
            >

            <input
                type="text"
                name="delivery_address"
                placeholder="Delivery Address"
                required
            >

            <select
                name="payment_method"
                id="paymentMethod"
                required
            >

                <option value="">
                    Select Payment Method
                </option>

                <option value="Cash on Delivery">
                    Cash on Delivery
                </option>

                <option value="eSewa">
                    eSewa
                </option>

            </select>

            <p id="esewaNotice">
                You will be redirected to eSewa after clicking
                the payment button.
            </p>

            <button
                type="submit"
                class="btn"
                id="checkoutButton"
                name="confirm_checkout"
            >
                Confirm Checkout
            </button>

        </form>

    <?php else: ?>

        <p class="empty">
            Your cart is empty!
        </p>

    <?php endif; ?>

</section>

<?php @include 'footer.php'; ?>

<script>

const paymentMethod =
    document.getElementById('paymentMethod');

const checkoutForm =
    document.getElementById('checkoutForm');

const checkoutButton =
    document.getElementById('checkoutButton');

const esewaNotice =
    document.getElementById('esewaNotice');

if (paymentMethod) {

    paymentMethod.addEventListener('change', function () {

        if (this.value === 'eSewa') {

            checkoutButton.innerText =
                'Pay with eSewa';

            esewaNotice.style.display =
                'block';

        } else {

            checkoutButton.innerText =
                'Confirm Checkout';

            esewaNotice.style.display =
                'none';
        }

    });

}

if (checkoutForm) {

    checkoutForm.addEventListener('submit', function (event) {

        if (paymentMethod.value === 'eSewa') {

            event.preventDefault();

            /*
            |--------------------------------------------------------------------------
            | Send checkout information to eSewa initiate file
            |--------------------------------------------------------------------------
            */

            checkoutForm.action =
                'esewa/esewa_initiate.php';

            checkoutForm.removeAttribute('id');

            checkoutForm.submit();
        }

    });

}

</script>

</body>
</html>