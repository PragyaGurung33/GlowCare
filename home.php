<?php
@include 'config.php';
session_start();
$user_id = $_SESSION['user_id'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Glowcare | Home</title>
   <link rel="stylesheet" href="css/style.css">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

   <style>
      /* --- Banner Container --- */
      .home-container {
         position: relative;
         overflow: hidden; /* Important: hides slides outside the view */
         width: 100%;
      }

      /* This is the "train" that holds all slides in a row */
      .slides-container {
         display: flex;
         width: 100%;
         transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1); /* The sliding animation */
      }

      .home-container .slide {
         min-width: 100%; /* Each slide takes full width */
         min-height: 70vh;
         display: flex;
         align-items: flex-end;
         justify-content: center;
         padding-bottom: 60px;
         background-size: cover !important;
         background-position: center !important;
      }

      .home-container .content {
         text-align: center;
         background: transparent !important;
         box-shadow: none !important;
      }

      .home-container .content .btn {
         display: inline-block;
         background-color: #e84393;
         color: #fff;
         padding: 12px 35px;
         border-radius: 5px;
         text-decoration: none;
         font-weight: bold;
         text-transform: uppercase;
      }

      /* --- CATEGORY SECTION --- */
      .category-section {
         padding: 30px 5%;
         background: #fff;
         display: flex;
         justify-content: center;
         gap: 20px;
         overflow-x: auto;
         white-space: nowrap;
      }

      .category-item {
         display: flex;
         flex-direction: column;
         align-items: center;
         text-decoration: none;
         min-width: 90px;
         transition: 0.3s;
      }

      .category-circle {
         width: 80px;
         height: 80px;
         background: #fff0f5;
         border-radius: 50%;
         display: flex;
         align-items: center;
         justify-content: center;
         margin-bottom: 10px;
         border: 1px solid #ffe4e1;
         transition: 0.3s;
      }

      .category-circle i { font-size: 30px; color: #333; }
      .category-item span { font-size: 13px; color: #444; font-weight: 500; }

      .category-item:hover .category-circle {
         transform: translateY(-5px);
         box-shadow: 0 5px 15px rgba(232, 67, 147, 0.2);
         background: #ffe4e1;
      }

      /* Navigation Arrows */
      #next-slide, #prev-slide {
         position: absolute;
         top: 50%;
         transform: translateY(-50%);
         height: 45px; width: 45px;
         line-height: 45px;
         background: rgba(255,255,255,0.8);
         color: #333;
         border-radius: 50%;
         text-align: center;
         cursor: pointer;
         z-index: 10;
      }
      #next-slide { right: 20px; }
      #prev-slide { left: 20px; }

      /* Product Grid */
      .product-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 25px; padding: 20px 10%; }
      .product-card { background: #fff; border: 1px solid #eee; border-radius: 8px; overflow: hidden; position: relative; transition: 0.3s; }
      .product-card:hover { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
      .img-container { height: 250px; position: relative; }
      .img-container img { width: 100%; height: 100%; object-fit: cover; }
      .wishlist-btn { position: absolute; top: 15px; right: 15px; background: #fff; color: #888; width: 35px; height: 35px; border-radius: 50%; border: none; cursor: pointer; z-index: 5; }
      .wishlist-btn.active { color: #e84393; }
      .pro-content { padding: 15px; text-align: center; }
      .stars { color: #f39c12; font-size: 12px; margin-bottom: 5px; }
      
      @media (max-width: 768px) { .product-grid { grid-template-columns: repeat(2, 1fr); } }
   </style>
</head>

<body>

   <?php @include 'header.php'; ?>

   <section class="home-container">
      <div class="slides-container" id="slider">
         <div class="slide" style="background-image: url('images/banner.png');">
            <div class="content"><a href="shop.php" class="btn">Shop Now</a></div>
         </div>
         <div class="slide" style="background-image: url('images/banner2.png');">
            <a href="shop.php?type=combo" class="btn">View Collection</a>
         </div>
      </div>
      <div id="next-slide" onclick="next()" class="fas fa-angle-right"></div>
      <div id="prev-slide" onclick="prev()" class="fas fa-angle-left"></div>
   </section>

   <section class="category-section">
      <?php
         $select_categories = mysqli_query($conn, "SELECT * FROM `categories` LIMIT 12");
         if(mysqli_num_rows($select_categories) > 0){
            while($fetch_category = mysqli_fetch_assoc($select_categories)){
               $cat_id = $fetch_category['category_id'];
               $cat_name = $fetch_category['category_name'];
               $icon_class = 'fas fa-magic'; 
               $lower_name = strtolower($cat_name);

               if(strpos($lower_name, 'sun') !== false) $icon_class = 'fas fa-sun';
               elseif(strpos($lower_name, 'hair') !== false) $icon_class = 'fas fa-wind';
               elseif(strpos($lower_name, 'lip') !== false) $icon_class = 'fas fa-eye-dropper';
               elseif(strpos($lower_name, 'body') !== false) $icon_class = 'fas fa-pump-soap';
               elseif(strpos($lower_name, 'make') !== false) $icon_class = 'fas fa-paint-brush';
               elseif(strpos($lower_name, 'combo') !== false) $icon_class = 'fas fa-box-open';
               elseif(strpos($lower_name, 'skin') !== false) $icon_class = 'fas fa-sparkles';
      ?>
         <a href="shop.php?category=<?= $cat_id; ?>" class="category-item">
            <div class="category-circle">
               <i class="<?= $icon_class; ?>"></i>
            </div>
            <span><?= htmlspecialchars($cat_name); ?></span>
         </a>
      <?php
            }
         } else {
            echo '<p class="empty">No categories added yet!</p>';
         }
      ?>
   </section>

   <section class="products">
      <h1 class="title" style="text-align: center; margin-top: 30px;">Top Rated Products</h1>
      <div class="product-grid">
         <?php
         $products = mysqli_query($conn, "
            SELECT p.*, AVG(r.rating) AS avg_rating, COUNT(r.rating) AS total_reviews
            FROM products p 
            LEFT JOIN ratings r ON p.product_id = r.product_id 
            GROUP BY p.product_id 
            ORDER BY avg_rating DESC, p.product_id DESC 
            LIMIT 12
         ");

         while ($p = mysqli_fetch_assoc($products)) {
            $avg = round($p['avg_rating'] ?? 0);
            $is_wishlisted = false;
            if ($user_id) {
               $check_w = mysqli_query($conn, "SELECT * FROM `wishlist` WHERE pid = '{$p['product_id']}' AND user_id = '$user_id'");
               if (mysqli_num_rows($check_w) > 0) $is_wishlisted = true;
            }
         ?>
            <div class="product-card">
               <div class="img-container">
                  <button type="button" onclick="toggleWishlist(<?= $p['product_id']; ?>, this)" class="wishlist-btn <?= $is_wishlisted ? 'active' : ''; ?>">
                     <i class="<?= $is_wishlisted ? 'fas' : 'far'; ?> fa-heart"></i>
                  </button>
                  <a href="view_page.php?pid=<?= $p['product_id']; ?>">
                     <img src="uploaded_img/<?= $p['product_image']; ?>" alt="">
                  </a>
               </div>
               <div class="pro-content">
                  <div class="pro-name" style="font-weight:600;"><?= $p['product_name']; ?></div>
                  <div class="stars">
                     <?php for($i=1; $i<=5; $i++) echo ($i<=$avg) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'; ?>
                     <span style="color:#888;">(<?= $p['total_reviews'] ?>)</span>
                  </div>
                  <div class="pro-price" style="color:#e84393; font-weight:bold;">Rs. <?= number_format($p['price']); ?>/-</div>
               </div>
               <a href="view_page.php?pid=<?= $p['product_id']; ?>" style="text-align:center; padding:10px; border-top:1px solid #eee; display:block; text-decoration:none; color:#555; font-size: 13px;">View Details</a>
            </div>
         <?php } ?>
      </div>
   </section>

   <?php @include 'footer.php'; ?>

   <script>
      let slider = document.getElementById('slider');
      let slides = document.querySelectorAll('.home-container .slide');
      let index = 0;

      function updateSlide() {
         // Shifting the container by multiples of 100%
         slider.style.transform = `translateX(-${index * 100}%)`;
      }

      function next() {
         index = (index + 1) % slides.length;
         updateSlide();
      }

      function prev() {
         index = (index - 1 + slides.length) % slides.length;
         updateSlide();
      }

      // Auto-slide every 5 seconds
      setInterval(next, 5000);

      function toggleWishlist(pid, btn) {
         const formData = new FormData();
         formData.append('pid', pid);
         fetch('add_to_wishlist.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
               if (data.status === 'login_required') window.location.href = 'login.php';
               if (data.status === 'success') {
                  const icon = btn.querySelector('i');
                  if (data.action === 'added') {
                     icon.classList.replace('far', 'fas');
                     btn.classList.add('active');
                  } else {
                     icon.classList.replace('fas', 'far');
                     btn.classList.remove('active');
                  }
               }
            });
      }
   </script>
</body>
</html>