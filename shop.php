<?php
@include 'config.php';
session_start();
$user_id = $_SESSION['user_id'] ?? null;

// 1. Build WHERE condition based on filters - UPDATED for Combo
$where = "1";

if (isset($_GET['type']) && $_GET['type'] == 'combo') {
    $where = "p.is_combo = 1"; // New logic for Banner click
} elseif (isset($_GET['category'])) {
    $where = "p.category_id='" . intval($_GET['category']) . "'";
} elseif (isset($_GET['subcategory'])) {
    $where = "p.subcategory_id='" . intval($_GET['subcategory']) . "'";
} elseif (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where = "(p.product_name LIKE '%$search%' OR p.description LIKE '%$search%')";
}

// 2. Fetch products with Rating Sort Logic (Preserved exactly as yours)
$select_products = mysqli_query($conn, "
    SELECT p.*, AVG(r.rating) AS avg_rating 
    FROM products p 
    LEFT JOIN ratings r ON p.product_id = r.product_id 
    WHERE $where 
    GROUP BY p.product_id 
    ORDER BY avg_rating DESC, p.product_id DESC
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Shop | GlowCare</title>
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
            position: relative;
            border: 1px solid #eee;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12);
        }

        .img-container {
            height: 250px;
            overflow: hidden;
            position: relative;
            /* Needed for absolute positioning of heart */
        }

        .img-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* --- HEART TOGGLE CSS --- */
        .wishlist-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 255, 255, 0.9);
            color: #888;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: none;
            z-index: 10;
            transition: 0.3s;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .wishlist-btn:hover {
            background: #fff;
            color: #e84393;
            transform: scale(1.1);
        }

        .wishlist-btn.active {
            color: #e84393;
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
            color: #333;
            text-decoration: none;
            margin-bottom: 5px;
        }

        .pro-price {
            font-size: 16px;
            font-weight: bold;
            color: #e84393;
            margin-bottom: 8px;
        }

        .out-of-stock-label {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(231, 76, 60, 0.9);
            color: #fff;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: bold;
            border-radius: 4px;
            z-index: 2;
        }

        .cart-btn {
            width: 100%;
            padding: 10px;
            border-radius: 6px;
            border: none;
            background: #e84393;
            color: #fff;
            cursor: pointer;
            font-weight: 500;
            margin-top: auto;
        }

        .cart-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .rating-row {
            font-size: 13px;
            color: #777;
            margin-bottom: 12px;
        }

        .rating-row i {
            color: #f39c12;
        }

        #cart-notif {
            position: fixed;
            top: 20px;
            right: 20px;
            color: #fff;
            padding: 12px 20px;
            border-radius: 6px;
            display: none;
            z-index: 999;
        }
    </style>
</head>

<body>
    <?php @include 'header.php'; ?>
    <div id="cart-notif"></div>

    <section class="products">
        <h1 class="title" style="text-align:center; margin:30px 0;">SHOPPING MORE</h1>
        <div class="product-grid">
            <?php
            if (mysqli_num_rows($select_products) > 0) {
                while ($p = mysqli_fetch_assoc($select_products)) {
                    $stock_count = $p['stock'] ?? 0;
                    $is_out_of_stock = ($stock_count <= 0);

                    // --- WISHLIST STATE CHECK ---
                    $is_wishlisted = false;
                    if ($user_id) {
                        $check_w = mysqli_query($conn, "SELECT * FROM `wishlist` WHERE pid = '{$p['product_id']}' AND user_id = '$user_id'");
                        if (mysqli_num_rows($check_w) > 0) $is_wishlisted = true;
                    }

                    // Rating stats
                    $stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS total_reviews FROM ratings WHERE product_id='{$p['product_id']}'"));
            ?>
                    <div class="product-card">

                        <div class="img-container">
                            <button type="button"
                                onclick="toggleWishlist(<?= $p['product_id']; ?>, this)"
                                class="wishlist-btn <?= $is_wishlisted ? 'active' : ''; ?>">
                                <i class="<?= $is_wishlisted ? 'fas' : 'far'; ?> fa-heart"></i>
                            </button>

                            <?php if ($is_out_of_stock): ?>
                                <div class="out-of-stock-label">OUT OF STOCK</div>
                            <?php endif; ?>

                            <a href="view_page.php?pid=<?= $p['product_id']; ?>">
                                <img src="uploaded_img/<?= htmlspecialchars($p['product_image']); ?>" alt="">
                            </a>
                        </div>

                        <div class="pro-details">
                            <a href="view_page.php?pid=<?= $p['product_id']; ?>" class="pro-name"><?= htmlspecialchars($p['product_name']); ?></a>
                            <div class="pro-price">Rs.<?= number_format($p['price'], 0); ?> /-</div>

                            <div class="rating-row">
                                <i class="fas fa-star"></i> <?= $stats['avg_rating'] ?? 0 ?> (<?= $stats['total_reviews'] ?? 0 ?>)
                            </div>

                            <button class="cart-btn"
                                data-pid="<?= $p['product_id']; ?>"
                                <?= $is_out_of_stock ? 'disabled' : ''; ?>>
                                <i class="fas <?= $is_out_of_stock ? 'fa-ban' : 'fa-shopping-cart'; ?>"></i>
                                <?= $is_out_of_stock ? 'Unavailable' : 'Add to Cart'; ?>
                            </button>
                        </div>
                    </div>
            <?php
                }
            } else {
                echo '<p class="empty" style="text-align:center; width:100%; grid-column: 1/-1;">No products found!</p>';
            }
            ?>
        </div>
    </section>

    <?php @include 'footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // WISHLIST FUNCTION (Matches Home Page)
        function toggleWishlist(pid, btn) {
            const formData = new FormData();
            formData.append('pid', pid);

            fetch('add_to_wishlist.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'login_required') {
                        window.location.href = 'login.php';
                        return;
                    }

                    if (data.status === 'success') {
                        const icon = btn.querySelector('i');
                        const countBadge = document.getElementById('wishlist-count');

                        if (data.action === 'added') {
                            icon.classList.replace('far', 'fas');
                            btn.classList.add('active');
                        } else {
                            icon.classList.replace('fas', 'far');
                            btn.classList.remove('active');
                        }

                        if (countBadge) {
                            countBadge.innerText = data.count;
                        }
                    }
                })
                .catch(err => console.error('Error:', err));
        }

        // CART FUNCTION
        $(document).ready(function() {
            $('.cart-btn').click(function(e) {
                e.preventDefault();
                let $btn = $(this);
                let pid = $btn.data('pid');

                $.ajax({
                    url: 'ajax_add_to_cart.php',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        pid: pid,
                        quantity: 1
                    },
                    success: function(res) {
                        const notif = $('#cart-notif');
                        if (res.status === 'success') {
                            notif.css({
                                'background': '#2ecc71',
                                'display': 'block'
                            }).text(res.message).delay(1500).fadeOut(400);
                            $('#cart-total').text(res.cart_count);
                        } else {
                            notif.css({
                                'background': '#e74c3c',
                                'display': 'block'
                            }).text(res.message).delay(1500).fadeOut(400);
                        }
                    }
                });
            });
        });
    </script>
</body>

</html>