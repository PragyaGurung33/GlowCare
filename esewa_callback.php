<?php

session_start();

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/esewa_config.php';

/*
|--------------------------------------------------------------------------
| DEBUG LOG
|--------------------------------------------------------------------------
*/

function esewa_debug_log($text)
{
    if (!ESEWA_DEBUG) {
        return;
    }

    file_put_contents(
        __DIR__ . '/esewa_debug.txt',
        date('Y-m-d H:i:s') .
        " " .
        $text .
        PHP_EOL,
        FILE_APPEND
    );
}

/*
|--------------------------------------------------------------------------
| READ eSEWA RESPONSE
|--------------------------------------------------------------------------
*/

$rawData = $_GET['data'] ?? '';
$failStatus = $_GET['status'] ?? '';

$esewaData = [];

if (!empty($rawData)) {

    $decoded = base64_decode($rawData, true);

    if ($decoded !== false) {

        esewa_debug_log(
            "DECODED: " . $decoded
        );

        $esewaData =
            json_decode($decoded, true) ?? [];
    }
}

$transactionUuid =
    $esewaData['transaction_uuid'] ?? '';

$totalAmount =
    $esewaData['total_amount'] ?? 0;

$transactionCode =
    $esewaData['transaction_code'] ?? '';

$esewaStatus =
    $esewaData['status'] ?? '';

/*
|--------------------------------------------------------------------------
| GET ORDER ID FROM SESSION
|--------------------------------------------------------------------------
*/

$orderId =
    (int)($_SESSION['esewa_order_id'] ?? 0);

$uid =
    (int)($_SESSION['esewa_uid'] ?? 0);

/*
|--------------------------------------------------------------------------
| FALLBACK: GET ORDER ID FROM TRANSACTION UUID
|--------------------------------------------------------------------------
*/

if (
    !$orderId &&
    preg_match(
        '/ORDER-(\d+)-/',
        $transactionUuid,
        $matches
    )
) {

    $orderId =
        (int)$matches[1];
}

/*
|--------------------------------------------------------------------------
| CLEAR SESSION
|--------------------------------------------------------------------------
*/

function clearEsewaSession()
{
    unset(
        $_SESSION['esewa_order_id'],
        $_SESSION['esewa_amount_npr'],
        $_SESSION['esewa_uid'],
        $_SESSION['esewa_transaction_uuid']
    );
}

/*
|--------------------------------------------------------------------------
| DELETE FAILED ORDER
|--------------------------------------------------------------------------
*/

function deleteEsewaOrder($conn, $orderId)
{
    if (!$orderId) {
        return;
    }

    mysqli_query(
        $conn,
        "DELETE FROM order_items
         WHERE order_id='$orderId'"
    );

    mysqli_query(
        $conn,
        "DELETE FROM orders
         WHERE id='$orderId'"
    );
}

/*
|--------------------------------------------------------------------------
| CHECK ORDER
|--------------------------------------------------------------------------
*/

function getOrder($conn, $orderId)
{
    if (!$orderId) {
        return null;
    }

    $result = mysqli_query(
        $conn,
        "SELECT *
         FROM orders
         WHERE id='$orderId'
         LIMIT 1"
    );

    if (!$result) {
        return null;
    }

    return mysqli_fetch_assoc($result);
}

/*
|--------------------------------------------------------------------------
| LOG CALLBACK
|--------------------------------------------------------------------------
*/

esewa_debug_log(
    "GET: " .
    print_r($_GET, true)
);

esewa_debug_log(
    "SESSION: " .
    print_r($_SESSION, true)
);

/*
|--------------------------------------------------------------------------
| ORDER NOT FOUND
|--------------------------------------------------------------------------
*/

if (!$orderId) {

    clearEsewaSession();

    header(
        "Location: ../checkout.php?error=payment"
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| IDEMPOTENCY
|--------------------------------------------------------------------------
*/

$order = getOrder(
    $conn,
    $orderId
);

if (!$order) {

    clearEsewaSession();

    header(
        "Location: ../checkout.php?error=payment&msg=" .
        urlencode("Order not found.")
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| IF ALREADY CONFIRMED
|--------------------------------------------------------------------------
*/

if (
    isset($order['order_status']) &&
    strtolower($order['order_status']) === 'confirmed'
) {

    clearEsewaSession();

    header(
        "Location: ../order_success.php?id=" .
        $orderId .
        "&paid=esewa"
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| CHECK SUCCESS RESPONSE
|--------------------------------------------------------------------------
*/

if (
    empty($rawData) ||
    strtoupper($esewaStatus) !== 'COMPLETE'
) {

    esewa_debug_log(
        "Payment failed/cancelled."
    );

    deleteEsewaOrder(
        $conn,
        $orderId
    );

    clearEsewaSession();

    header(
        "Location: ../checkout.php?error=cancelled"
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| VERIFY CALLBACK SIGNATURE
|--------------------------------------------------------------------------
*/

$signedFieldNames =
    explode(
        ',',
        $esewaData['signed_field_names'] ?? ''
    );

$sigParts = [];

foreach ($signedFieldNames as $field) {

    if (!isset($esewaData[$field])) {

        deleteEsewaOrder(
            $conn,
            $orderId
        );

        clearEsewaSession();

        header(
            "Location: ../checkout.php?error=payment&msg=" .
            urlencode("Invalid payment response.")
        );

        exit;
    }

    $sigParts[] =
        $field . '=' . $esewaData[$field];
}

$sigMessage =
    implode(',', $sigParts);

$expectedSignature =
    base64_encode(
        hash_hmac(
            'sha256',
            $sigMessage,
            ESEWA_SECRET,
            true
        )
    );

$receivedSignature =
    $esewaData['signature'] ?? '';

if (
    !hash_equals(
        $expectedSignature,
        $receivedSignature
    )
) {

    esewa_debug_log(
        "SIGNATURE MISMATCH"
    );

    deleteEsewaOrder(
        $conn,
        $orderId
    );

    clearEsewaSession();

    header(
        "Location: ../checkout.php?error=payment&msg=" .
        urlencode(
            "Payment signature could not be verified."
        )
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| VERIFY PAYMENT WITH eSEWA
|--------------------------------------------------------------------------
*/

$cleanAmount =
    str_replace(
        ',',
        '',
        $totalAmount
    );

$verifyUrl =
    ESEWA_VERIFY_URL .
    '?' .
    http_build_query([
        'product_code' =>
            ESEWA_MERCHANT_CODE,

        'transaction_uuid' =>
            $transactionUuid,

        'total_amount' =>
            $cleanAmount
    ]);

$ch = curl_init();

curl_setopt_array(
    $ch,
    [

        CURLOPT_URL =>
            $verifyUrl,

        CURLOPT_RETURNTRANSFER =>
            true,

        CURLOPT_HTTPGET =>
            true,

        CURLOPT_HTTPHEADER =>
            [
                'Content-Type: application/json'
            ],

        CURLOPT_TIMEOUT =>
            30,

        CURLOPT_SSL_VERIFYPEER =>
            true

    ]
);

$response =
    curl_exec($ch);

$httpCode =
    curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );

$curlError =
    curl_error($ch);

curl_close($ch);

esewa_debug_log(
    "VERIFY RESPONSE: " .
    $response
);

if (
    $curlError ||
    !$response
) {

    clearEsewaSession();

    header(
        "Location: ../checkout.php?error=network"
    );

    exit;
}

$verify =
    json_decode(
        $response,
        true
    );

if (
    isset($verify['error_message']) &&
    !isset($verify['status'])
) {

    clearEsewaSession();

    header(
        "Location: ../checkout.php?error=esewa_unavailable"
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| VERIFY STATUS
|--------------------------------------------------------------------------
*/

$verifyStatus =
    strtoupper(
        $verify['status'] ?? ''
    );

if ($verifyStatus !== 'COMPLETE') {

    deleteEsewaOrder(
        $conn,
        $orderId
    );

    clearEsewaSession();

    header(
        "Location: ../checkout.php?error=payment&msg=" .
        urlencode(
            "Payment verification failed."
        )
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| VERIFY AMOUNT
|--------------------------------------------------------------------------
*/

$paidAmount =
    (float)str_replace(
        ',',
        '',
        $verify['total_amount'] ??
        $cleanAmount
    );

$expectedAmount =
    (float)(
        $_SESSION['esewa_amount_npr'] ??
        $order['total_price']
    );

if (
    abs(
        $paidAmount -
        $expectedAmount
    ) > 1
) {

    mysqli_query(
        $conn,
        "UPDATE orders
         SET order_status='Suspicious'
         WHERE id='$orderId'"
    );

    clearEsewaSession();

    header(
        "Location: ../checkout.php?error=mismatch"
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| UPDATE ORDER
|--------------------------------------------------------------------------
*/

$transactionCodeDB =
    mysqli_real_escape_string(
        $conn,
        $transactionCode
    );

$transactionUuidDB =
    mysqli_real_escape_string(
        $conn,
        $transactionUuid
    );

/*
|--------------------------------------------------------------------------
| UPDATE BASE ORDER COLUMNS
|--------------------------------------------------------------------------
*/

mysqli_query(
    $conn,
    "UPDATE orders
     SET
        order_status='Confirmed',
        payment_status='Paid'
     WHERE id='$orderId'"
);

/*
|--------------------------------------------------------------------------
| OPTIONAL eSEWA COLUMNS
|--------------------------------------------------------------------------
|
| These are added only if they already exist.
|
*/

$columns = [];

$columnsResult =
    mysqli_query(
        $conn,
        "SHOW COLUMNS FROM orders"
    );

if ($columnsResult) {

    while (
        $column =
        mysqli_fetch_assoc($columnsResult)
    ) {

        $columns[] =
            $column['Field'];
    }
}

if (
    in_array(
        'esewa_transaction_code',
        $columns
    )
) {

    mysqli_query(
        $conn,
        "UPDATE orders
         SET esewa_transaction_code='$transactionCodeDB'
         WHERE id='$orderId'"
    );
}

if (
    in_array(
        'esewa_ref_id',
        $columns
    )
) {

    mysqli_query(
        $conn,
        "UPDATE orders
         SET esewa_ref_id='$transactionUuidDB'
         WHERE id='$orderId'"
    );
}

if (
    in_array(
        'payment_method',
        $columns
    )
) {

    mysqli_query(
        $conn,
        "UPDATE orders
         SET payment_method='eSewa'
         WHERE id='$orderId'"
    );
}

/*
|--------------------------------------------------------------------------
| REDUCE STOCK
|--------------------------------------------------------------------------
|
| IMPORTANT:
| Do this only after successful eSewa verification.
|
*/

$items =
    mysqli_query(
        $conn,
        "SELECT product_id, quantity
         FROM order_items
         WHERE order_id='$orderId'"
    );

if ($items) {

    while (
        $item =
        mysqli_fetch_assoc($items)
    ) {

        $pid =
            (int)$item['product_id'];

        $qty =
            (int)$item['quantity'];

        mysqli_query(
            $conn,
            "UPDATE products
             SET stock =
                 GREATEST(stock - $qty, 0)
             WHERE product_id='$pid'"
        );
    }
}

/*
|--------------------------------------------------------------------------
| CLEAR CART
|--------------------------------------------------------------------------
*/

if ($uid) {

    mysqli_query(
        $conn,
        "DELETE FROM cart
         WHERE user_id='$uid'"
    );
}

/*
|--------------------------------------------------------------------------
| CLEAR SESSION
|--------------------------------------------------------------------------
*/

clearEsewaSession();

/*
|--------------------------------------------------------------------------
| SUCCESS
|--------------------------------------------------------------------------
*/

header(
    "Location: ../order_success.php?id=" .
    $orderId .
    "&paid=esewa"
);

exit;

?>