<?php
@include 'config.php';
session_start();

// Check if admin is logged in
$admin_id = $_SESSION['admin_id'] ?? null;
if(!$admin_id){
    header('location:admin_login.php');
    exit;
}

// Add stock for product
if(isset($_POST['add_stock'])){
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];

    // Fetch existing stock
    $check = mysqli_query($conn, "SELECT stock FROM products WHERE id='$product_id'");
    $product = mysqli_fetch_assoc($check);

    // Update stock
    $new_stock = $product['stock'] + $quantity;
    mysqli_query($conn, "UPDATE products SET stock='$new_stock' WHERE id='$product_id'");
    $message[] = "Stock updated successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Stock</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php @include 'admin_header.php'; ?>

<section class="heading">
    <h1>Manage Product Stock</h1>
</section>

<section class="stock-management">
    <table>
        <thead>
            <tr>
                <th>Product ID</th>
                <th>Name</th>
                <th>Current Stock</th>
                <th>Add Stock</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $products = mysqli_query($conn, "SELECT * FROM products");
            while($p = mysqli_fetch_assoc($products)){
            ?>
            <tr>
                <td><?php echo $p['id']; ?></td>
                <td><?php echo $p['name']; ?></td>
                <td><?php echo $p['stock']; ?></td>
                <td>
                    <form action="" method="POST">
                        <input type="number" name="quantity" min="1" required>
                        <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                        <input type="submit" name="add_stock" value="Add Stock" class="btn">
                    </form>
                </td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</section>

<?php @include 'admin_footer.php'; ?>

</body>
</html>