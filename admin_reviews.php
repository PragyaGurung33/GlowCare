<?php
@include 'config.php';
session_start();

/* --- 1. ADMIN AUTH CHECK --- */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('location:login.php');
    exit;
}

/* --- 2. HANDLE DELETION --- */
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM `ratings` WHERE id = '$delete_id'") or die('Delete failed');
    header('location:admin_reviews.php');
    exit;
}

/* --- 3. FETCH DATA (DEFINING VARIABLES) --- */
// Fetch all individual reviews
$ratings_query = mysqli_query($conn, "
    SELECT r.*, u.name AS user_name, p.product_name 
    FROM ratings r
    JOIN users u ON r.user_id = u.id
    JOIN products p ON r.product_id = p.product_id
    ORDER BY r.created_at DESC
");

// Fetch performance summary
$avg_query = mysqli_query($conn, "
    SELECT p.product_id, p.product_name, AVG(r.rating) AS avg_rating, COUNT(r.id) AS total_ratings
    FROM products p
    LEFT JOIN ratings r ON p.product_id = r.product_id
    GROUP BY p.product_id
    HAVING total_ratings > 0
");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin - Reviews & Ratings</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin_style.css">
    <style>
        /* --- Styles matching admin_users.php --- */
        .ratings-section {
            padding: 20px;
        }

        .ratings-section .title {
            text-align: center;
            margin-bottom: 25px;
            color: #e84393;
            font-size: 2.5rem;
        }

        .ratings-section h2 {
            font-size: 1.8rem;
            color: #333;
            margin: 30px 0 15px;
            padding-left: 10px;
            border-left: 5px solid #e84393;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 3rem;
        }

        table thead {
            background: linear-gradient(135deg, #e84393 0%, #d63384 100%);
            color: #fff;
        }

        table th {
            padding: 1.2rem;
            text-align: left;
            text-transform: uppercase;
            font-size: 1rem;
        }

        table td {
            padding: 1.2rem;
            border-bottom: 1px solid #eee;
            color: #444;
            font-size: 1.1rem;
        }

        table tbody tr:hover {
            background: #f8f9fa;
        }

        .rating-stars {
            color: #f39c12;
        }

        .delete-btn {
            color: #c0392b;
            font-size: 1.5rem;
            transition: 0.3s;
        }

        .delete-btn:hover {
            color: #e74c3c;
            transform: scale(1.2);
        }

        .stat-badge {
            background: #fff3cd;
            color: #856404;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>

    <?php @include 'admin_header.php'; ?>

    <section class="ratings-section">

        <h1 class="title">Manage Feedbacks</h1>

        <h2><i class="fas fa-comments"></i> Individual User Reviews</h2>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Customer</th>
                    <th>Rating</th>
                    <th>Review Message</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Check if variable exists and query was successful
                if (isset($ratings_query) && mysqli_num_rows($ratings_query) > 0):
                    while ($r = mysqli_fetch_assoc($ratings_query)):
                ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($r['product_name']) ?></td>
                            <td><?= htmlspecialchars($r['user_name']) ?></td>
                            <td>
                                <?php
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $r['rating'] ? "<span class='rating-stars'>&#9733;</span>" : "<span class='rating-stars' style='color:#ccc;'>&#9733;</span>";
                                }
                                ?>
                            </td>
                            <td style="max-width: 300px;"><?= htmlspecialchars($r['review']) ?></td>
                            <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                            <td>
                                <a href="admin_reviews.php?delete=<?= $r['id'] ?>" class="delete-btn" onclick="return confirm('Delete this review permanently?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding: 20px; color: #666;">No reviews found in the database.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h2><i class="fas fa-chart-line"></i> Product Performance Summary</h2>
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>Average Rating</th>
                    <th>Total Engagement</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (isset($avg_query) && mysqli_num_rows($avg_query) > 0):
                    while ($data = mysqli_fetch_assoc($avg_query)):
                ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($data['product_name']) ?></td>
                            <td>
                                <span style="font-size: 1.2rem; font-weight: bold;">
                                    <?= round($data['avg_rating'], 1) ?>
                                </span> / 5
                            </td>
                            <td><span class="stat-badge"><?= $data['total_ratings'] ?> Total Reviews</span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" style="text-align:center; padding: 20px; color: #666;">No performance data available.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

    </section>

</body>

</html>