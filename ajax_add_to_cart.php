
<?php
@include 'config.php';
session_start();

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please login first!']);
    exit;
}

$user_id = $_SESSION['user_id'];
$pid = mysqli_real_escape_string($conn, $_POST['pid']);
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

// 2. Check if product exists in products table (to get price/name)
$select_p = mysqli_query($conn, "SELECT * FROM `products` WHERE product_id = '$pid'");
if (mysqli_num_rows($select_p) > 0) {
    $fetch_p = mysqli_fetch_assoc($select_p);
    $name = mysqli_real_escape_string($conn, $fetch_p['product_name']);
    $price = $fetch_p['price'];
    $image = $fetch_p['product_image'];

    // 3. Check if this product is ALREADY in this user's cart
    $check_cart = mysqli_query($conn, "SELECT * FROM `cart` WHERE pid = '$pid' AND user_id = '$user_id'");

    if (mysqli_num_rows($check_cart) > 0) {
        // UPDATE: Increment quantity if it's already there
        mysqli_query($conn, "UPDATE `cart` SET quantity = quantity + $quantity WHERE pid = '$pid' AND user_id = '$user_id'");
    } else {
        // INSERT: Add a new row if it's a new product
        mysqli_query($conn, "INSERT INTO `cart`(user_id, pid, name, price, quantity, image) VALUES('$user_id', '$pid', '$name', '$price', '$quantity', '$image')");
    }

    // 4. CRITICAL STEP: Count the NEW total for the header
    // Use COUNT(*) for unique items (rows) or SUM(quantity) for total pieces
    $cart_count_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM `cart` WHERE user_id = '$user_id'");
    $cart_count_data = mysqli_fetch_assoc($cart_count_query);
    $total_items = $cart_count_data['total'];

    echo json_encode([
        'status' => 'success',
        'message' => 'Added to cart!',
        'cart_count' => $total_items
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Product not found!']);
}