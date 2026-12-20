<?php

session_start();

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/esewa_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$receiver_name = trim($_POST['receiver_name'] ?? '');
$delivery_address = trim($_POST['delivery_address'] ?? '');
$payment_method = $_POST['payment_method'] ?? '';

if ($payment_method !== 'eSewa') {
    header("Location: ../checkout.php?error=invalid_payment");
    exit;
}

if ($receiver_name === '' || $delivery_address === '') {
    header("Location: ../checkout.php?error=details");
    exit;
}

/*
|--------------------------------------------------------------------------
| GET CART
|--------------------------------------------------------------------------
*/

$cart_query = mysqli_query(
    $conn,
    "SELECT * FROM cart WHERE user_id='$user_id'"
);

if (!$cart_query || mysqli_num_rows($cart_query) == 0) {
    header("Location: ../checkout.php?error=empty_cart");
    exit;
}

$grand_total = 0;
$cart_items = [];

while ($cart = mysqli_fetch_assoc($cart_query)) {

    $pid = (int) $cart['pid'];
    $quantity = (int) $cart['quantity'];
    $price = (float) $cart['price'];

    /*
    |--------------------------------------------------------------------------
    | CHECK PRODUCT
    |--------------------------------------------------------------------------
    */

    $product_query = mysqli_query(
        $conn,
        "SELECT product_id, product_name, stock
         FROM products
         WHERE product_id='$pid'"
    );

    if (!$product_query || mysqli_num_rows($product_query) == 0) {
        die("Product not found.");
    }

    $product = mysqli_fetch_assoc($product_query);

    /*
    |--------------------------------------------------------------------------
    | CHECK STOCK
    |--------------------------------------------------------------------------
    */

    if ($quantity <= 0) {
        die("Invalid quantity.");
    }

    if ($quantity > (int)$product['stock']) {
        die(
            "Not enough stock for " .
            htmlspecialchars($product['product_name'])
        );
    }

    $subtotal = $price * $quantity;

    $grand_total += $subtotal;

    $cart_items[] = [
        'product_id' => $pid,
        'price'      => $price,
        'quantity'   => $quantity
    ];
}

/*
|--------------------------------------------------------------------------
| CREATE ORDER
|--------------------------------------------------------------------------
|
| IMPORTANT:
| This uses the columns from your checkout code:
|
| user_id
| total_price
| order_date
| payment_status
| order_status
| receiver_name
| delivery_address
|
*/

$receiver_name_db = mysqli_real_escape_string(
    $conn,
    $receiver_name
);

$delivery_address_db = mysqli_real_escape_string(
    $conn,
    $delivery_address
);

$grand_total_db = number_format(
    $grand_total,
    2,
    '.',
    ''
);

$order_query = mysqli_query(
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
        '$grand_total_db',
        NOW(),
        'eSewa',
        'Pending',
        '$receiver_name_db',
        '$delivery_address_db'
    )"
);

if (!$order_query) {
    die(
        "Order creation failed: " .
        mysqli_error($conn)
    );
}

$order_id = mysqli_insert_id($conn);

/*
|--------------------------------------------------------------------------
| INSERT ORDER ITEMS
|--------------------------------------------------------------------------
*/

foreach ($cart_items as $item) {

    $pid = (int)$item['product_id'];
    $price = (float)$item['price'];
    $quantity = (int)$item['quantity'];

    $item_query = mysqli_query(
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
            '$pid',
            '$price',
            '$quantity'
        )"
    );

    if (!$item_query) {

        mysqli_query(
            $conn,
            "DELETE FROM order_items
             WHERE order_id='$order_id'"
        );

        mysqli_query(
            $conn,
            "DELETE FROM orders
             WHERE id='$order_id'"
        );

        die(
            "Order item creation failed: " .
            mysqli_error($conn)
        );
    }
}

/*
|--------------------------------------------------------------------------
| CREATE TRANSACTION UUID
|--------------------------------------------------------------------------
*/

$transaction_uuid =
    'ORDER-' .
    $order_id .
    '-' .
    time();

/*
|--------------------------------------------------------------------------
| SAVE eSEWA SESSION
|--------------------------------------------------------------------------
*/

$_SESSION['esewa_order_id'] = $order_id;
$_SESSION['esewa_amount_npr'] = $grand_total;
$_SESSION['esewa_uid'] = $user_id;
$_SESSION['esewa_transaction_uuid'] = $transaction_uuid;

/*
|--------------------------------------------------------------------------
| eSEWA SIGNATURE
|--------------------------------------------------------------------------
*/

$product_code = ESEWA_MERCHANT_CODE;

$total_amount = number_format(
    $grand_total,
    2,
    '.',
    ''
);

$signed_field_names =
    'total_amount,transaction_uuid,product_code';

$message =
    'total_amount=' . $total_amount .
    ',transaction_uuid=' . $transaction_uuid .
    ',product_code=' . $product_code;

$signature = base64_encode(
    hash_hmac(
        'sha256',
        $message,
        ESEWA_SECRET,
        true
    )
);

?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Redirecting to eSewa</title>
</head>

<body>

<p style="text-align:center;font-size:20px;">
    Redirecting to eSewa...
</p>

<form
    id="esewaForm"
    action="<?= htmlspecialchars(ESEWA_PAYMENT_URL); ?>"
    method="POST"
>

    <input
        type="hidden"
        name="amount"
        value="<?= htmlspecialchars($total_amount); ?>"
    >

    <input
        type="hidden"
        name="tax_amount"
        value="0"
    >

    <input
        type="hidden"
        name="total_amount"
        value="<?= htmlspecialchars($total_amount); ?>"
    >

    <input
        type="hidden"
        name="transaction_uuid"
        value="<?= htmlspecialchars($transaction_uuid); ?>"
    >

    <input
        type="hidden"
        name="product_code"
        value="<?= htmlspecialchars($product_code); ?>"
    >

    <input
        type="hidden"
        name="product_service_charge"
        value="0"
    >

    <input
        type="hidden"
        name="product_delivery_charge"
        value="0"
    >

    <input
        type="hidden"
        name="success_url"
        value="<?= htmlspecialchars(ESEWA_SUCCESS_URL); ?>"
    >

    <input
        type="hidden"
        name="failure_url"
        value="<?= htmlspecialchars(ESEWA_FAILURE_URL); ?>"
    >

    <input
        type="hidden"
        name="signed_field_names"
        value="<?= htmlspecialchars($signed_field_names); ?>"
    >

    <input
        type="hidden"
        name="signature"
        value="<?= htmlspecialchars($signature); ?>"
    >

</form>

<script>
    document.getElementById('esewaForm').submit();
</script>

</body>
</html>