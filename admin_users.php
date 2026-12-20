<?php
@include 'config.php';
session_start();

/* ADMIN AUTH CHECK */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
   header('Location: login.php');
   exit;
}

/* ADMIN DETAILS */
$admin_id   = $_SESSION['user_id'];
$admin_name = $_SESSION['name'] ?? 'Admin'; // Fixed the undefined warning here

$message = []; // Initialize message array to avoid warnings

// Handle deletion safely
if (isset($_GET['delete'])) {
   $delete_id = intval($_GET['delete']);

   $user_q = mysqli_query($conn, "SELECT user_type FROM `users` WHERE id='$delete_id' LIMIT 1") or die('query failed');
   if (mysqli_num_rows($user_q) > 0) {
      $user = mysqli_fetch_assoc($user_q);

      if ($user['user_type'] != 'admin') {
         mysqli_query($conn, "DELETE FROM `users` WHERE id='$delete_id'") or die('query failed');
         header('location:admin_users.php');
         exit;
      } else {
         $message[] = "Admin user cannot be deleted!";
      }
   }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Dashboard - Users</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/admin_style.css">
   <style>
      /* ... your existing styles ... */
      .message-box {
         padding: 10px 20px;
         margin: 10px auto;
         max-width: 1200px;
         background: #e74c3c;
         color: #fff;
         border-radius: 5px;
         text-align: center;
      }
   </style>
</head>

<body>

   <?php @include 'admin_header.php'; ?>

   <section class="users">

      <h1 class="title">User Accounts</h1>

      <?php
      if (!empty($message)) {
         foreach ($message as $msg) {
            echo '<div class="message-box">' . $msg . '</div>';
         }
      }
      ?>

      <?php
      $select_users = mysqli_query($conn, "SELECT * FROM `users` ORDER BY id DESC") or die('query failed');
      if (mysqli_num_rows($select_users) > 0) {
      ?>

         <table>
            <thead>
               <tr>
                  <th>User ID</th>
                  <th>Username</th>
                  <th>Email</th>
                  <th>User Type</th>
                  <th>Actions</th>
               </tr>
            </thead>
            <tbody>
               <?php while ($fetch_users = mysqli_fetch_assoc($select_users)) { ?>
                  <tr>
                     <td>#<?php echo $fetch_users['id']; ?></td>
                     <td><?php echo htmlspecialchars($fetch_users['name']); ?></td>
                     <td><?php echo htmlspecialchars($fetch_users['email']); ?></td>
                     <td>
                        <span style="color: <?php echo ($fetch_users['user_type'] == 'admin') ? '#f39c12' : '#333'; ?>; font-weight: 600;">
                           <?php echo htmlspecialchars(ucfirst($fetch_users['user_type'])); ?>
                        </span>
                     </td>
                     <td>
                        <?php if ($fetch_users['user_type'] != 'admin') { ?>
                           <a href="admin_users.php?delete=<?php echo $fetch_users['id']; ?>"
                              onclick="return confirm('Delete this user?');"
                              class="delete-btn">
                              <i class="fas fa-trash"></i> Delete
                           </a>
                        <?php } else { ?>
                           <span style="color: #999; font-style: italic;">Protected</span>
                        <?php } ?>
                     </td>
                  </tr>
               <?php } ?>
            </tbody>
         </table>

      <?php
      } else {
         echo '<p style="text-align: center; padding: 20px; color: #666;">No users found.</p>';
      }
      ?>

   </section>

   <script src="js/admin_script.js"></script>

</body>

</html>