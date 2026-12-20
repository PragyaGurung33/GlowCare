<?php
@include 'config.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;

if (!isset($_GET['pid'])) {
    header("Location: shop.php");
    exit;
}
$pid = intval($_GET['pid']);
$select_product = mysqli_query($conn, "SELECT * FROM products WHERE product_id='$pid'");
$product = mysqli_fetch_assoc($select_product);

if (!$product) {
    echo "Product not found!";
    exit;
}

// Logic to handle Add to Cart
if (isset($_POST['add_to_cart'])) {
    if (!$user_id) {
        header('location:login.php');
        exit;
    } else {
        $qty = intval($_POST['quantity']);
        $p_name = mysqli_real_escape_string($conn, $product['product_name']);
        $p_price = $product['price'];
        $p_image = $product['product_image'];

        $check_cart = mysqli_query($conn, "SELECT * FROM `cart` WHERE pid = '$pid' AND user_id = '$user_id'");
        if (mysqli_num_rows($check_cart) > 0) {
            mysqli_query($conn, "UPDATE `cart` SET quantity = quantity + $qty WHERE pid = '$pid' AND user_id = '$user_id'");
            $message[] = 'Quantity updated in cart!';
        } else {
            mysqli_query($conn, "INSERT INTO `cart`(user_id, pid, name, price, quantity, image) VALUES('$user_id', '$pid', '$p_name', '$p_price', '$qty', '$p_image')");
            $message[] = 'Added to cart!';
        }
    }
}

// Ratings stats
$rating_q = mysqli_query($conn, "SELECT AVG(rating) AS avg_rating, COUNT(*) AS total_ratings FROM ratings WHERE product_id='$pid'");
$rating_data = mysqli_fetch_assoc($rating_q);
$avg_rating = round($rating_data['avg_rating'] ?? 0, 1);
$total_ratings = $rating_data['total_ratings'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($product['product_name']) ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .product-detail {
            max-width: 1000px;
            margin: 50px auto;
            background: #fff;
            padding: 40px;
            display: flex;
            gap: 50px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            align-items: flex-start;
        }

        .product-detail img {
            width: 400px;
            border-radius: 10px;
        }

        .product-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
        }

        .description {
            font-size: 1.8rem;
            line-height: 1.6;
            color: #444;
            margin: 15px 0;
        }

        .price {
            font-size: 2.5rem;
            font-weight: bold;
            color: #e84393;
        }

        .btn-small {
            padding: 8px 15px;
            font-size: 1.3rem;
            background: #e84393;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-small:hover {
            transform: scale(1.05);
        }

        .btn-review {
            background: #2ecc71;
            margin-top: 10px;
        }

        /* Star Picker Styling */
        .star-picker {
            font-size: 2.5rem;
            color: #ccc;
            cursor: pointer;
            margin-bottom: 5px;
        }

        .star-picker i:hover,
        .star-picker i.active {
            color: #f39c12;
        }

        .stock-badge {
            padding: 4px 10px;
            font-size: 1.1rem;
            border-radius: 4px;
            font-weight: 600;
        }

        .in-stock {
            background: #e3f9e5;
            color: #1f7a2d;
        }

        .out-of-stock {
            background: #ffe3e3;
            color: #b32d2d;
        }

        .qty-container {
            display: flex;
            align-items: center;
            border: 1px solid #ddd;
            border-radius: 5px;
            overflow: hidden;
        }

        .qty-btn {
            padding: 5px 10px;
            border: none;
            background: #f0f0f0;
            cursor: pointer;
        }

        #qty {
            width: 40px;
            text-align: center;
            border: none;
            font-size: 1.4rem;
        }

        .review-section {
            width: 100%;
            border-top: 1px solid #eee;
            padding-top: 20px;
            margin-top: 10px;
        }

        textarea {
            width: 100%;
            height: 80px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-top: 10px;
        }
    </style>
</head>

<body>
    <?php @include 'header.php'; ?>

    <div class="product-detail">
        <img src="uploaded_img/<?= $product['product_image'] ?>">

        <div class="product-info">
            <h1 style="font-size: 3rem;"><?= htmlspecialchars($product['product_name']) ?></h1>
            <div class="star-picker">
                <i class="fas fa-star" data-value="1"></i>
                <i class="fas fa-star" data-value="2"></i>
                <i class="fas fa-star" data-value="3"></i>
                <i class="fas fa-star" data-value="4"></i>
                <i class="fas fa-star" data-value="5"></i>
            </div>

            <p class="price">Rs. <?= number_format($product['price']) ?>/-</p>
            <?php if ($product['stock'] > 0): ?>
                <span class="stock-badge in-stock">Stock: Available</span>
                <div class="description"><?= nl2br(htmlspecialchars($product['description'])) ?></div>

                <form method="POST" style="display:flex; flex-direction:column; gap:10px;">
                    <div class="qty-container">
                        <button type="button" class="qty-btn" onclick="document.getElementById('qty').stepDown()">-</button>
                        <input type="number" id="qty" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>" readonly>
                        <button type="button" class="qty-btn" onclick="document.getElementById('qty').stepUp()">+</button>
                    </div>
                    <button type="submit" name="add_to_cart" class="btn-small">Add to Cart</button>
                </form>
            <?php else: ?>
                <span class="stock-badge out-of-stock">Currently Out of Stock</span>
                <div class="description"><?= nl2br(htmlspecialchars($product['description'])) ?></div>
            <?php endif; ?>

            <div class="review-section">
                <?php if ($user_id): ?>
                    <form id="ratingForm">

                        <input type="hidden" id="selected_rating" value="0">

                        <textarea id="reviewContent" placeholder="Write a review..."></textarea>

                        <button type="submit" class="btn-small btn-review">Submit Rating</button>
                    </form>
                <?php else: ?>
                    <p style="font-size: 1.2rem;">Please <a href="login.php" style="color:#e84393;">login</a> to rate.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php @include 'footer.php'; ?>

    <script>
        const stars = document.querySelectorAll('.star-picker i');
        const ratingInput = document.getElementById('selected_rating');

        stars.forEach(star => {
            star.addEventListener('click', function() {
                const val = this.getAttribute('data-value');
                ratingInput.value = val;
                stars.forEach(s => {
                    s.classList.toggle('active', s.getAttribute('data-value') <= val);
                });
            });
        });

        const ratingForm = document.getElementById('ratingForm');
        if (ratingForm) {
            ratingForm.onsubmit = function(e) {
                e.preventDefault();
                const rating = ratingInput.value;
                const review = document.getElementById('reviewContent').value;
                const pid = "<?= $pid ?>";

                if (rating == 0) {
                    alert("Please select a star rating!");
                    return;
                }

                const formData = new FormData();
                formData.append('product_id', pid);
                formData.append('rating', rating);
                formData.append('review', review); // Sends empty string if nothing typed

                fetch('rating.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        alert(data.message);
                        if (data.status === 'success') location.reload();
                    })
                    .catch(err => console.error(err));
            };
        }
    </script>
</body>

</html>