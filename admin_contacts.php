<?php
@include 'config.php';
session_start();

// 1. Handle Delete Message
if (isset($_GET['delete'])) {
   $delete_id = intval($_GET['delete']);
   mysqli_query($conn, "DELETE FROM `message` WHERE id = $delete_id") or die('Query failed');
   header('location:admin_contacts.php');
   exit;
}

// 2. Handle Admin Reply Submission
if (isset($_POST['send_reply'])) {
   $msg_id = intval($_POST['msg_id']);
   $reply_text = mysqli_real_escape_string($conn, $_POST['reply_text']);

   mysqli_query($conn, "UPDATE `message` SET admin_reply = '$reply_text' WHERE id = $msg_id") or die('Query failed');
   $message[] = 'Reply sent successfully!';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <title>Admin Messages</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/admin_style.css">
   <style>
      /* Existing styles kept... adding Reply specific styles */
      .messages {
         padding: 20px;
      }

      .messages .title {
         text-align: center;
         margin-bottom: 25px;
         font-size: 2rem;
      }

      .messages table {
         width: 100%;
         border-collapse: collapse;
         background: #fff;
         box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
      }

      .messages table thead {
         background: linear-gradient(135deg, #e84393 0%, #d63384 100%);
         color: #fff;
      }

      .messages table th,
      td {
         padding: 1rem;
         text-align: left;
         border-bottom: 1px solid #eee;
      }

      .reply-btn {
         background: #3498db;
         color: #fff;
         padding: 0.4rem 0.8rem;
         border-radius: 5px;
         text-decoration: none;
         font-size: 0.9rem;
         transition: 0.3s;
         display: inline-flex;
         align-items: center;
         gap: 5px;
      }

      .reply-btn:hover {
         background: #2980b9;
         transform: translateY(-2px);
      }

      .delete-btn {
         background: #c0392b;
         color: #fff;
         padding: 0.4rem 0.8rem;
         border-radius: 5px;
         text-decoration: none;
         font-size: 0.9rem;
      }

      /* Simple Reply Form Styling */
      .reply-form-container {
         display: none;
         position: fixed;
         top: 50%;
         left: 50%;
         transform: translate(-50%, -50%);
         background: white;
         padding: 20px;
         box-shadow: 0 0 20px rgba(0, 0, 0, 0.3);
         z-index: 1000;
         border-radius: 10px;
         width: 400px;
      }

      .reply-form-container textarea {
         width: 100%;
         height: 100px;
         margin-top: 10px;
         padding: 10px;
         border: 1px solid #ddd;
      }

      .overlay {
         display: none;
         position: fixed;
         top: 0;
         left: 0;
         width: 100%;
         height: 100%;
         background: rgba(0, 0, 0, 0.5);
         z-index: 999;
      }

      .status-replied {
         color: #27ae60;
         font-weight: bold;
         font-size: 0.8rem;
         display: block;
         margin-top: 5px;
      }
   </style>
</head>

<body>

   <?php @include 'admin_header.php'; ?>

   <section class="messages">
      <h1 class="title">User Messages</h1>

      <?php
      $select_message = mysqli_query($conn, "SELECT * FROM `message` ORDER BY id DESC") or die('Query failed');
      if (mysqli_num_rows($select_message) > 0) {
      ?>
         <table>
            <thead>
               <tr>
                  <th>Name & Contact</th>
                  <th>Message</th>
                  <th>Admin Reply</th>
                  <th>Actions</th>
               </tr>
            </thead>
            <tbody>
               <?php while ($fetch_message = mysqli_fetch_assoc($select_message)) { ?>
                  <tr>
                     <td>
                        <strong><?= $fetch_message['name']; ?></strong><br>
                        <small><?= $fetch_message['email']; ?></small><br>
                        <small><?= $fetch_message['number']; ?></small>
                     </td>
                     <td style="max-width: 250px;"><?= $fetch_message['message']; ?></td>
                     <td style="max-width: 200px; color: #666;">
                        <?= $fetch_message['admin_reply'] ? $fetch_message['admin_reply'] : 'No reply yet'; ?>
                     </td>
                     <td>
                        <a href="javascript:void(0)" class="reply-btn" onclick="openReplyModal(<?= $fetch_message['id']; ?>, '<?= addslashes($fetch_message['name']); ?>')">
                           <i class="fas fa-reply"></i> Reply
                        </a>
                        <a href="admin_contacts.php?delete=<?= $fetch_message['id']; ?>" onclick="return confirm('Delete this message?');" class="delete-btn">
                           <i class="fas fa-trash"></i>
                        </a>
                     </td>
                  </tr>
               <?php } ?>
            </tbody>
         </table>
      <?php } else {
         echo '<p class="empty">You have no messages!</p>';
      } ?>
   </section>

   <div class="overlay" id="overlay" onclick="closeReplyModal()"></div>
   <div class="reply-form-container" id="replyModal">
      <h3>Reply to: <span id="replyToName"></span></h3>
      <form action="" method="POST">
         <input type="hidden" name="msg_id" id="modal_msg_id">
         <textarea name="reply_text" placeholder="Write your reply here..." required></textarea>
         <div style="margin-top: 10px; display: flex; gap: 10px;">
            <button type="submit" name="send_reply" class="reply-btn">Send Reply</button>
            <button type="button" onclick="closeReplyModal()" style="background:#95a5a6; color:white; border:none; padding:5px 10px; border-radius:5px; cursor:pointer;">Cancel</button>
         </div>
      </form>
   </div>

   <script>
      function openReplyModal(id, name) {
         document.getElementById('modal_msg_id').value = id;
         document.getElementById('replyToName').innerText = name;
         document.getElementById('replyModal').style.display = 'block';
         document.getElementById('overlay').style.display = 'block';
      }

      function closeReplyModal() {
         document.getElementById('replyModal').style.display = 'none';
         document.getElementById('overlay').style.display = 'none';
      }
   </script>

</body>

</html>