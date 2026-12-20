<?php
@include 'config.php';
session_start();

// 1. Check Connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    header('location:login.php');
    exit;
}

// 2. Handle Remove Item
if (isset($_GET['remove'])) {
    $remove_id = mysqli_real_escape_string($conn, $_GET['remove']);
    mysqli_query($conn, "DELETE FROM `wishlist` WHERE id = '$remove_id' AND user_id = '$user_id'");
    header('location:wishlist.php');
}

// 3. Handle Add to Cart from Wishlist
if (isset($_POST['add_to_cart'])) {
    $pid = mysqli_real_escape_string($conn, $_POST['pid']);
    $p_name = mysqli_real_escape_string($conn, $_POST['p_name']);
    $p_price = mysqli_real_escape_string($conn, $_POST['p_price']);
    $p_image = mysqli_real_escape_string($conn, $_POST['p_image']);
    $p_qty = 1;

    // Check if item is already in cart
    $check_cart = mysqli_query($conn, "SELECT * FROM `cart` WHERE pid = '$pid' AND user_id = '$user_id'");

    if (mysqli_num_rows($check_cart) > 0) {
        echo "<script>alert('Item already in cart!');</script>";
    } else {
        // Insert into cart
        $insert_cart = mysqli_query($conn, "INSERT INTO `cart`(user_id, pid, name, price, quantity, image) VALUES('$user_id', '$pid', '$p_name', '$p_price', '$p_qty', '$p_image')");

        if ($insert_cart) {
            // Optional: Remove from wishlist after adding to cart
            mysqli_query($conn, "DELETE FROM `wishlist` WHERE pid = '$pid' AND user_id = '$user_id'");
            header('location:cart.php');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Wishlist | Glowcare</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .wishlist-container {
            padding: 40px 10%;
            display: grid;
            grid-template-columns: repeat(4, 1fr); 
            gap: 25px;
        }

        .box {
            background: #fff;
            border: 1px solid #eee;
            padding: 20px;
            text-align: center;
            position: relative;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            transition: .3s;
        }

        .box:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 18px rgba(0,0,0,0.12);
        }

        .box img {
            height: 200px;
            width: 100%;
            object-fit: contain;
            margin-bottom: 15px;
        }

        .box h3 {
            margin: 10px 0;
            font-size: 16px;
            color: #333;
            height: 40px;
            overflow: hidden;
        }

        .box .price {
            color: #e84393;
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .rating-row {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #777;
            margin-bottom: 12px;
        }

        .rating-row i {
            color: #f39c12;
        }

        /* Buttons */
        .button-group {
            display: flex;
            gap: 8px;
            margin-top: auto;
            flex-wrap: nowrap;
        }

        .btn-cart, .btn-view {
            flex: 1;
            padding: 8px 12px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 6px;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            border: none;
            transition: 0.3s;
        }

        .btn-cart {
            background: #e84393;
            color: white;
        }

        .btn-cart:hover {
            background: #d63384;
        }

        .btn-view {
            background: black;
            color: white;
        }

        .btn-view:hover {
            background: #333;
        }

        .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            color: #ccc;
            font-size: 18px;
            text-decoration: none;
        }

        /* Responsive */
        @media (max-width: 1100px) { .wishlist-container { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { .wishlist-container { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php @include 'header.php'; ?>

<h1 style="text-align:center; margin-top:30px;">Your Wishlist</h1>

<section class="wishlist-container">
    <?php
    $select_wishlist = mysqli_query($conn, "SELECT * FROM `wishlist` WHERE user_id = '$user_id'");

    if (mysqli_num_rows($select_wishlist) > 0) {
        while ($fetch = mysqli_fetch_assoc($select_wishlist)) {

            // Fetch ratings
            $stats = mysqli_fetch_assoc(mysqli_query($conn, "
                SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS total_reviews 
                FROM ratings 
                WHERE product_id='{$fetch['pid']}'
            "));

            // Fetch sold count
            $sold_q = mysqli_fetch_assoc(mysqli_query($conn, "
                SELECT SUM(quantity) AS sold_count 
                FROM order_items 
                WHERE product_id='{$fetch['pid']}'
            "));
            $sold_count = $sold_q['sold_count'] ?? 0;
    ?>
        <div class="box">
            <a href="wishlist.php?remove=<?= $fetch['id']; ?>" class="fas fa-times close-btn" onclick="return confirm('Remove this item?');"></a>

            <a href="view_page.php?pid=<?= $fetch['pid']; ?>">
                <img src="uploaded_img/<?= $fetch['image']; ?>" alt="">
            </a>

            <h3><?= $fetch['name']; ?></h3>
            <div class="price">Rs. <?= number_format($fetch['price']); ?>/-</div>

            <div class="rating-row">
                <i class="fas fa-star"></i>
                <?= $stats['avg_rating'] ?? 0 ?>
                (<?= $stats['total_reviews'] ?? 0 ?>)
                • <?= (int)$sold_count ?> sold
            </div>

            <div class="button-group">
                <form action="" method="POST" style="flex:1;">
                    <input type="hidden" name="pid" value="<?= $fetch['pid']; ?>">
                    <input type="hidden" name="p_name" value="<?= $fetch['name']; ?>">
                    <input type="hidden" name="p_price" value="<?= $fetch['price']; ?>">
                    <input type="hidden" name="p_image" value="<?= $fetch['image']; ?>">
                    <button type="submit" name="add_to_cart" class="btn-cart">Add to Cart</button>
                </form>
                <a href="view_page.php?pid=<?= $fetch['pid']; ?>" class="btn-view">View</a>
            </div>
        </div>
    <?php
        }
    } else {
        echo '<div style="grid-column: 1/-1; text-align:center; padding: 50px;">
                <p style="font-size: 18px; color: #666;">Your wishlist is empty!</p>
                <a href="shop.php" style="color: #e84393;">Go shopping</a>
              </div>';
    }
    ?>
</section>

<?php @include 'footer.php'; ?>

</body>
</html>