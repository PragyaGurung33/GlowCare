<?php
if (!isset($conn)) {
   @include 'config.php';
}

if (session_status() === PHP_SESSION_NONE) {
   session_start();
}

$user_id   = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? null;

/* FETCH CATEGORIES */
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");

/* FETCH SUBCATEGORIES */
$subQuery = mysqli_query($conn, "SELECT * FROM subcategories ORDER BY subcategory_name ASC");

/* STRUCTURE SUBCATEGORIES */
$subList = [];
while ($sub = mysqli_fetch_assoc($subQuery)) {
   $subList[$sub['category_id']][] = $sub;
}

/* COUNTS */
$cart_count = 0;
$wishlist_count = 0;

if ($user_id) {
   $cart_count = mysqli_fetch_assoc(
      mysqli_query($conn, "SELECT COUNT(*) AS c FROM cart WHERE user_id='$user_id'")
   )['c'];

   $wishlist_count = mysqli_fetch_assoc(
      mysqli_query($conn, "SELECT COUNT(*) AS c FROM wishlist WHERE user_id='$user_id'")
   )['c'];
} else {
   if (isset($_SESSION['guest_cart'])) {
      $cart_count = count($_SESSION['guest_cart']);
   }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <title>Glowcare</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

   <style>
      :root {
         --pink: #e84393;
         --black: #333;
         --white: #fff;
         --light: #666;
         --shadow: 0 .5rem 1rem rgba(0, 0, 0, .1);
      }

      * {
         margin: 0;
         padding: 0;
         box-sizing: border-box;
         font-family: 'Rubik', sans-serif;
         text-decoration: none;
      }

      body {
         background: #f5f5f5
      }

      /* HEADER */
      .header {
         position: sticky;
         top: 0;
         z-index: 1000;
         background: var(--white);
         box-shadow: var(--shadow);
      }

      .header .flex {
         max-width: 1200px;
         margin: auto;
         padding: 1rem 2rem;
         display: flex;
         justify-content: space-between;
         align-items: center;
      }

      /* LOGO */
      .logo {
         font-size: 3.5rem;
         color: var(--black);
         display: flex;
         align-items: center;
      }

      .logo img {
         height: 60px;
         margin-right: 10px;
      }

      /* NAVBAR */
      .navbar ul {
         list-style: none;
         display: flex;
         align-items: center;
         gap: 1.5rem;
      }

      .navbar a {
         font-size: 1.6rem;
         color: var(--light);
      }

      .navbar a:hover {
         color: var(--pink)
      }

      /* CATEGORY */
      .category-dropdown {
         position: relative
      }

      .category-btn {
         font-size: 2rem;
         cursor: pointer;
         color: var(--light);
      }

      .category-btn:hover {
         color: var(--pink);
      }

      .category-menu {
         position: absolute;
         top: 100%;
         left: 50%;
         transform: translateX(-50%);
         background: var(--white);
         display: none;
         gap: 1.2rem;
         padding: 1rem;
         box-shadow: var(--shadow);
         border-radius: .5rem;
         white-space: nowrap;
      }

      .category-dropdown:hover .category-menu {
         display: flex;
      }

      .category-item {
         position: relative;
         text-align: center
      }

      .category-item>a {
         font-size: 1.3rem;
         font-weight: 600;
         color: var(--black);
      }

      .category-item>a:hover {
         color: var(--pink)
      }

      .subcategory-menu {
         display: none;
         position: absolute;
         top: 100%;
         left: 50%;
         transform: translateX(-50%);
         background: var(--white);
         box-shadow: var(--shadow);
         border-radius: .4rem;
         min-width: 140px;
      }

      .category-item:hover .subcategory-menu {
         display: flex;
         flex-direction: column;
      }

      .subcategory-menu a {
         padding: .5rem;
         font-size: 1.2rem;
         color: var(--light);
      }

      .subcategory-menu a:hover {
         background: var(--pink);
         color: #fff;
      }

      /* SEARCH */
      .search-bar {
         position: relative
      }

      .search-bar input {
         padding: .6rem 2.5rem .6rem 1rem;
         border-radius: 2rem;
         border: 1px solid var(--black);
      }

      .search-bar button {
         position: absolute;
         right: .7rem;
         top: 50%;
         transform: translateY(-50%);
         border: none;
         background: none;
         color: var(--pink);
      }

      /* ICONS */
      .header-icons a {
         font-size: 1.8rem;
         color: var(--light);
         position: relative;
      }

      .count {
         position: absolute;
         top: -6px;
         right: -10px;
         background: var(--pink);
         color: #fff;
         font-size: .8rem;
         border-radius: 50%;
         padding: 2px 6px;
      }

      /* USER MENU */
      .user-menu {
         position: relative;
         /* Needed for absolute positioning of dropdown */
         display: inline-block;
         /* Inline-block ensures dropdown works */
         cursor: pointer;
      }

      /* USER ICON (same size as cart) */
      .user-icon {
         display: flex;
         align-items: center;
         gap: 6px;
         font-size: 1.8rem;
         color: var(--light);
      }

      .user-icon:hover {
         color: var(--pink);
      }

      /* DROPDOWN */
      .dropdown {
         display: none;
         position: absolute;
         top: 120%;
         /* Just below icon */
         left: 50%;
         transform: translateX(-50%);
         background: var(--white);
         box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
         border-radius: 0.5rem;
         min-width: 140px;
         padding: 0.4rem 0;
         text-align: center;
         z-index: 1000;
         /* Make sure it’s above other elements */
      }

      /* SHOW DROPDOWN ON HOVER */
      .user-menu:hover .dropdown {
         display: block;
      }

      /* DROPDOWN LINKS */
      .dropdown a {
         display: block;
         width: 100%;
         /* Make full width clickable */
         padding: 0.6rem 1rem;
         font-size: 1.3rem;
         color: var(--black);
         text-decoration: none;
      }

      /* HOVER EFFECT */
      .dropdown a:hover {
         background: var(--pink);
         color: #fff;
         border-radius: 0.3rem;
      }
   </style>
</head>

<body>

   <header class="header">
      <div class="flex">

         <a href="home.php" class="logo">
            <img src="logo.png"> Glowcare
         </a>
<nav class="navbar">
   <ul>
      <li><a href="home.php">Home</a></li>
      <li><a href="home.php#remedies">Remedies</a></li>
      <li><a href="shop.php">Shop</a></li>
      <li><a href="contact.php">Contact</a></li>
      <li>
         <form action="search_page.php" method="get" class="search-bar">
            <input type="text" name="search" placeholder="Search..." required>
            <button><i class="fas fa-search"></i></button>
         </form>
      </li>
      <?php if ($user_id): ?>
         <li class="header-icons">
            <a href="wishlist.php">
               <i class="fas fa-heart"></i>
               <?php if ($wishlist_count > 0): ?><span class="count"><?= $wishlist_count ?></span><?php endif; ?>
            </a>
         </li>
      <?php endif; ?>
      <li class="header-icons">
         <a href="cart.php">
            <i class="fas fa-shopping-cart"></i>
            <?php if ($cart_count > 0): ?><span class="count"><?= $cart_count ?></span><?php endif; ?>
         </a>
      </li>
      <li class="user-menu">
         <div class="user-icon"><i class="fas fa-user"></i></div>
         <div class="dropdown">
            <?php if ($user_id): ?>
               <a href="my_orders.php">My Orders</a>
               <a href="logout.php">Logout</a>
            <?php else: ?>
               <a href="login.php">Login</a>
               <a href="register.php">Register</a>
            <?php endif; ?>
         </div>
      </li>
   </ul>
</nav>

      </div>
   </header>

</body>

</html>