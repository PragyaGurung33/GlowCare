<?php
@include 'config.php';
session_start();

/* ADMIN AUTH CHECK */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
   header('Location: login.php');
   exit;
}

/* ADMIN SESSION DATA */
$admin_id    = $_SESSION['user_id'];
$admin_name  = $_SESSION['name'];
$admin_email = $_SESSION['email'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Admin Panel</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
   <style>
      @import url('https://fonts.googleapis.com/css2?family=Rubik:wght@300;400;500;600&display=swap');

      :root {
         --pink: #e84393;
         --red: #c0392b;
         --black: #333;
         --white: #fff;
         --light-bg: #f4f6f8;
         --box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
      }

      * {
         font-family: 'Rubik', sans-serif;
         margin: 0;
         padding: 0;
         box-sizing: border-box;
      }

      body {
         display: flex;
         min-height: 100vh;
         background: var(--light-bg);
      }

      /* =========== Sidebar =========== */
      .sidebar {
         width: 10%;
         min-width: 180px;
         height: 100vh;
         position: sticky;
         top: 0;
         background: var(--white);
         box-shadow: var(--box-shadow);
         display: flex;
         flex-direction: column;
         padding: 2rem 1rem;
      }

      .sidebar .logo {
         font-size: 1.8rem;
         color: var(--pink);
         text-align: center;
         margin-bottom: 2rem;
         font-weight: 600;
      }

      .sidebar a {
         display: block;
         padding: .8rem 1rem;
         margin-bottom: .8rem;
         font-size: 1.2rem;
         color: var(--black);
         border-radius: 10px;
         text-decoration: none;
         transition: .3s;
      }

      .sidebar a:hover {
         background: var(--pink);
         color: var(--white);
         transform: translateX(5px);
      }

      /* =========== Main Content =========== */
      .main-content {
         width: 90%;
         padding: 2rem;
         overflow: auto;
      }

      /* =========== Top Header =========== */
      .top-header {
         display: flex;
         justify-content: flex-end;
         align-items: center;
         margin-bottom: 1.5rem;
         position: relative;
      }

      .top-header .user-icon {
         font-size: 1.8rem;
         cursor: pointer;
         color: var(--black);
         background: var(--white);
         padding: .4rem .6rem;
         border-radius: 50%;
         box-shadow: var(--box-shadow);
      }

      .top-header .user-icon:hover {
         color: var(--pink);
         transform: scale(1.1);
      }

      .account-box {
         position: absolute;
         top: 120%;
         right: 0;
         background: var(--white);
         border-radius: 10px;
         box-shadow: var(--box-shadow);
         padding: 0.6rem;
         width: 160px;
         display: none;
         text-align: center;
         z-index: 10;
      }

      .account-box.active {
         display: block;
      }

      .account-box p {
         font-size: 0.9rem;
         margin-bottom: 0.3rem;
      }

      .account-box p span {
         color: var(--pink);
         font-weight: 500;
      }

      .account-box .logout-btn {
         display: block;
         margin-top: 0.6rem;
         padding: 0.4rem;
         border-radius: 10px;
         background: var(--red);
         color: #fff;
         text-decoration: none;
         font-weight: 500;
         font-size: 0.85rem;
      }

      .account-box .logout-btn:hover {
         background: #a62821;
      }

      /* =========== Tables =========== */
      table {
         width: 100%;
         border-collapse: collapse;
         background: var(--white);
         border-radius: 5px;
         overflow: hidden;
         box-shadow: var(--box-shadow);
         margin-top: 1rem;
      }

      table th,
      table td {
         padding: .8rem 1rem;
         text-align: left;
         border-bottom: 1px solid #ddd;
         font-size: 1.1rem;
      }

      table th {
         background: #f5f5f5;
         color: var(--pink);
         font-weight: 600;
      }

      table tr:hover {
         background: #f0f0f0;
      }

      /* Buttons */
      .btn,
      .option-btn,
      .delete-btn {
         padding: .4rem .8rem;
         border: none;
         border-radius: 5px;
         cursor: pointer;
         text-decoration: none;
         font-size: 1rem;
         margin-right: .3rem;
      }

      .option-btn {
         background: var(--pink);
         color: #fff;
      }

      .delete-btn {
         background: var(--red);
         color: #fff;
      }

      .option-btn:hover {
         opacity: .9;
      }

      .delete-btn:hover {
         opacity: .9;
      }

      /* =========== Responsive =========== */
      @media(max-width:768px) {
         body {
            flex-direction: column;
         }

         .sidebar {
            width: 100%;
            height: auto;
            flex-direction: row;
            overflow-x: auto;
            position: sticky;
            top: 0;
            z-index: 100;
         }

         .sidebar a {
            flex: 1;
            text-align: center;
            margin-bottom: 0;
            padding: .8rem 0;
            font-size: 1rem;
         }

         .main-content {
            width: 100%;
            padding: 1rem;
         }
      }
   </style>
</head>

<body>

   <div class="sidebar">
      <div class="logo">AdminPanel</div>
      <a href="admin_page.php"><i class="fas fa-home"></i> Home</a>
      <a href="admin_products.php"><i class="fas fa-box"></i> Products</a>
      <a href="admin_orders.php"><i class="fas fa-shopping-cart"></i> Orders</a>
      <a href="admin_users.php"><i class="fas fa-users"></i> Users</a>
      <a href="admin_reviews.php"><i class="fas fa-star"></i> Reviews</a>
      <a href="admin_contacts.php"><i class="fas fa-envelope"></i> Messages</a>
      <a href="categories.php"><i class="fas fa-list"></i> Categories</a>
   </div>

   <div class="main-content">
      <div class="top-header">
         <div class="user-icon" id="user-btn">
            <i class="fas fa-user"></i>
            <div class="account-box" id="account-box">
               <p>Admin: <span><?= htmlspecialchars($admin_name); ?></span></p>
               <p>Email: <span><?= $_SESSION['email'] ?? ''; ?></span></p>
               <a href="logout.php" class="logout-btn">Logout</a>
            </div>
         </div>
      </div>

      <script>
         const userBtn = document.getElementById('user-btn');
         const accountBox = document.getElementById('account-box');
         userBtn.addEventListener('click', () => {
            accountBox.classList.toggle('active');
         });
         document.addEventListener('click', function(e) {
            if (!userBtn.contains(e.target) && !accountBox.contains(e.target)) {
               accountBox.classList.remove('active');
            }
         });
      </script>