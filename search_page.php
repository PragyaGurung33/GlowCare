<?php
@include 'config.php';
session_start();
$user_id = $_SESSION['user_id'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Search Products</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        .product-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            max-width: 1200px;
            margin: auto;
            padding: 20px;
        }

        .product-card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: .3s;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12);
        }

        .img-container {
            height: 250px;
            overflow: hidden;
        }

        .img-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: .3s ease;
        }

        .img-container:hover img {
            transform: scale(1.05);
        }

        .pro-details {
            padding: 14px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .pro-name {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 6px;
            color: #333;
            text-decoration: none;
        }

        .pro-name:hover {
            text-decoration: underline;
        }

        .pro-price {
            font-size: 16px;
            font-weight: bold;
            color: #e84393;
            margin-bottom: 6px;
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

        /* BUTTONS */
        .btn-row {
            display: flex;
            gap: 8px;
            margin-top: auto;
        }

        .btn {
            flex: 1;
            text-align: center;
            padding: 8px;
            border-radius: 6px;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }

        /* Add to Cart - Pink */
        .cart-btn {
            background: #e84393;
            color: white;
        }

        .cart-btn:hover {
            background: #d63384;
        }

        /* View - Black */
        .view-btn {
            background: black;
            color: white;
        }

        .view-btn:hover {
            background: #333;
        }

        .title {
            text-align: center;
            font-size: 2.5rem;
            margin: 20px 0;
        }

        .empty {
            text-align: center;
            font-size: 1.2rem;
            color: #e84393;
            margin: 30px 0;
        }

        @media(max-width:992px) {
            .product-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media(max-width:768px) {
            .product-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width:480px) {
            .product-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <?php @include 'header.php'; ?>

    <section class="products">
        <h1 class="title">Search Results</h1>
        <div class="product-grid">

            <?php
            if (isset($_GET['search'])) {
                $search_box = mysqli_real_escape_string($conn, $_GET['search']);

                $select_products = mysqli_query($conn, "
        SELECT * FROM products 
        WHERE product_name LIKE '%$search_box%' 
        OR description LIKE '%$search_box%'
    ");

                if (mysqli_num_rows($select_products) > 0) {

                    while ($p = mysqli_fetch_assoc($select_products)) {


                        $stats = mysqli_fetch_assoc(mysqli_query($conn, "
                SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS total_reviews 
                FROM ratings 
                WHERE product_id='{$p['product_id']}'
            "));

                        
                        $sold_q = mysqli_fetch_assoc(mysqli_query($conn, "
                SELECT SUM(quantity) AS sold_count 
                FROM order_items 
                WHERE product_id='{$p['product_id']}'
            "));

                        $sold_count = $sold_q['sold_count'] ?? 0;
            ?>

                        <div class="product-card">

                            <a href="view_page.php?pid=<?= $p['product_id']; ?>" class="img-container">
                                <img src="uploaded_img/<?= htmlspecialchars($p['product_image']); ?>"
                                    alt="<?= htmlspecialchars($p['product_name']); ?>">
                            </a>

                            <div class="pro-details">

                                <a href="view_page.php?pid=<?= $p['product_id']; ?>" class="pro-name">
                                    <?= htmlspecialchars($p['product_name']); ?>
                                </a>

                                <div class="pro-price">
                                    Rs.<?= number_format($p['price'], 0); ?> /-
                                </div>

                                <div class="rating-row">
                                    <i class="fas fa-star"></i>
                                    <?= $stats['avg_rating'] ?? 0 ?>
                                    (<?= $stats['total_reviews'] ?? 0 ?>)
                                    • <?= (int)$sold_count ?> sold
                                </div>


                                <div class="btn-row">


                                    <form action="cart.php" method="POST">
                                        <input type="hidden" name="product_id" value="<?= $p['product_id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" name="add_to_cart" class="btn cart-btn">
                                            Add to Cart
                                        </button>
                                    </form>

                                    
                                    <a href="view_page.php?pid=<?= $p['product_id']; ?>" class="btn view-btn">
                                        View
                                    </a>

                                </div>

                            </div>
                        </div>

            <?php
                    }
                } else {
                    echo '<p class="empty">No results found!</p>';
                }
            } else {
                echo '<p class="empty">Search for a product to see results!</p>';
            }
            ?>

        </div>
    </section>

    <?php @include 'footer.php'; ?>

</body>

</html>