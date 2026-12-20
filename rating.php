<?php
include 'config.php';
session_start();

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'] ?? null;
// Check for both 'product_id' and 'pid' to be safe
$pid = intval($_POST['product_id'] ?? $_POST['pid'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$review = mysqli_real_escape_string($conn, trim($_POST['review'] ?? ''));

if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Please login to submit a review.']);
    exit;
}

if ($pid <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid product ID or rating (1-5 only).']);
    exit;
}

// Check if user has already rated this specific product
$check = mysqli_query($conn, "SELECT id FROM ratings WHERE user_id='$user_id' AND product_id='$pid'");

if (mysqli_num_rows($check) > 0) {
    // Update existing rating
    $query = "UPDATE ratings SET rating='$rating', review='$review', updated_at=NOW() WHERE user_id='$user_id' AND product_id='$pid'";
    $msg = "Your review has been updated!";
} else {
    // Insert new rating
    $query = "INSERT INTO ratings (user_id, product_id, rating, review, created_at, updated_at) VALUES ('$user_id', '$pid', '$rating', '$review', NOW(), NOW())";
    $msg = "Thank you! Your review was submitted.";
}

if (mysqli_query($conn, $query)) {
    // Calculate new averages to update the UI instantly
    $stats = mysqli_query($conn, "SELECT AVG(rating) as avg, COUNT(*) as total FROM ratings WHERE product_id='$pid'");
    $row = mysqli_fetch_assoc($stats);
    
    echo json_encode([
        'status' => 'success',
        'message' => $msg,
        'avg_rating' => round($row['avg'], 1),
        'total_ratings' => $row['total']
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($conn)]);
}
exit;
?>