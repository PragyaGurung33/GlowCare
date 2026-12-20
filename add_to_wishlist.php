<?php
@include 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(['status' => 'login_required']);
    exit;
}

if (isset($_POST['pid'])) {
    $pid = mysqli_real_escape_string($conn, $_POST['pid']);

    
    $product_query = mysqli_query($conn, "SELECT * FROM `products` WHERE product_id = '$pid'");
    $p = mysqli_fetch_assoc($product_query);

    $p_name = $p['product_name'];
    $p_price = $p['price'];
    $p_image = $p['product_image'];

    
    $check_wishlist = mysqli_query($conn, "SELECT * FROM `wishlist` WHERE pid = '$pid' AND user_id = '$user_id'");

    if (mysqli_num_rows($check_wishlist) > 0) {
        mysqli_query($conn, "DELETE FROM `wishlist` WHERE pid = '$pid' AND user_id = '$user_id'");
        $action = 'removed';
    } else {
        mysqli_query($conn, "INSERT INTO `wishlist`(user_id, pid, name, price, image) VALUES('$user_id', '$pid', '$p_name', '$p_price', '$p_image')");
        $action = 'added';
    }

    
    $count_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM `wishlist` WHERE user_id = '$user_id'");
    $count_data = mysqli_fetch_assoc($count_res);

    echo json_encode([
        'status' => 'success',
        'action' => $action,
        'count' => $count_data['total']
    ]);
    exit;
}
?>