<?php
@include 'config.php';
session_start();

// Admin Authentication
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = [];

/* ================= ADD PRODUCT ================= */
if (isset($_POST['add_product'])) {
    $name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category = $_POST['category_id'];
    $subcategory = $_POST['subcategory_id'];
    $desc = mysqli_real_escape_string($conn, $_POST['description']);

    $image = $_FILES['product_image']['name'];
    $image_tmp_name = $_FILES['product_image']['tmp_name'];
    $image_folder = 'uploaded_img/' . $image;

    if (empty($subcategory)) {
        $message[] = 'Error: You must select a subcategory!';
    } else {
        $insert_query = mysqli_query($conn, "INSERT INTO `products`(product_name, category_id, subcategory_id, price, stock, description, product_image) 
            VALUES('$name', '$category', '$subcategory', '$price', '$stock', '$desc', '$image')");

        if ($insert_query) {
            if (!is_dir('uploaded_img')) {
                mkdir('uploaded_img');
            }
            move_uploaded_file($image_tmp_name, $image_folder);
            $message[] = 'Product added successfully!';
        } else {
            $message[] = 'Database Error: ' . mysqli_error($conn);
        }
    }
}

/* ================= UPDATE PRODUCT ================= */
if (isset($_POST['update_product'])) {
    $update_p_id = $_POST['update_p_id'];
    $update_name = mysqli_real_escape_string($conn, $_POST['update_name']);
    $update_price = $_POST['update_price'];
    $update_stock = $_POST['update_stock'];
    $update_category = $_POST['update_category'];
    $update_sub = $_POST['update_subcategory'];
    $update_desc = mysqli_real_escape_string($conn, $_POST['update_description']);

    mysqli_query($conn, "UPDATE `products` SET product_name = '$update_name', category_id = '$update_category', subcategory_id = '$update_sub', price = '$update_price', stock = '$update_stock', description = '$update_desc' WHERE product_id = '$update_p_id'");

    if (!empty($_FILES['update_image']['name'])) {
        $update_image = $_FILES['update_image']['name'];
        move_uploaded_file($_FILES['update_image']['tmp_name'], 'uploaded_img/' . $update_image);
        mysqli_query($conn, "UPDATE `products` SET product_image = '$update_image' WHERE product_id = '$update_p_id'");
    }
    header('location:admin_products.php');
}

/* ================= DELETE PRODUCT ================= */
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM `products` WHERE product_id = '$delete_id'");
    header('location:admin_products.php');
}
// Changed ORDER BY from product_id to product_name ASC
$products = mysqli_query($conn, "SELECT p.*, c.category_name, s.subcategory_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.category_id 
    JOIN subcategories s ON p.subcategory_id = s.subcategory_id 
    ORDER BY p.product_name ASC") or die(mysqli_error($conn));

$categories_list = mysqli_query($conn, "SELECT * FROM categories");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admin - Manage Products</title>
    <link rel="stylesheet" href="css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        body {
            display: flex;
            align-items: flex-start;
            background: #f7f7f7;
            margin: 0;
            font-family: 'Rubik', sans-serif;
        }

        header,
        .sidebar {
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 1000;
        }

        .main-content {
            flex: 1;
            padding: 20px;
        }

        .title {
            font-size: 2rem;
            color: #333;
            text-transform: uppercase;
            text-align: center;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
        }

        th,
        td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #e84393;
            color: #fff;
        }

        /* BUTTON STYLES */
        .btn {
            padding: 10px 20px;
            border: none;
            cursor: pointer;
            border-radius: 5px;
            color: #fff !important;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }

        .btn-add {
            background: #e84393;
            margin-bottom: 20px;
        }

        .btn-edit {
            background: #3498db !important;
            margin-right: 5px;
        }

        /* BLUE BOX */
        .btn-delete {
            background: #e74c3c !important;
        }

        /* RED BOX */
        .btn:hover {
            opacity: 0.8;
        }

        /* MODAL */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
        }

        .modal-content {
            background: #fff;
            margin: 5% auto;
            padding: 30px;
            width: 500px;
            border-radius: 8px;
        }

        .modal-content input,
        .modal-content select,
        .modal-content textarea {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
    </style>
</head>

<body>
    <?php @include 'admin_header.php'; ?>

    <section class="main-content">
        <h1 class="title">Product Management</h1>
        <?php foreach ($message as $m) echo "<p style='color:red; text-align:center;'>$m</p>"; ?>

        <div style="text-align: right; margin-bottom: 20px;">
            <button class="btn btn-add" onclick="$('#addModal').show()">+ Add New Product</button>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Subcategory</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($products)): ?>
                    <tr>
                        <td><img src="uploaded_img/<?= $row['product_image'] ?>" width="50"></td>
                        <td><?= htmlspecialchars($row['product_name']) ?></td>
                        <td><?= htmlspecialchars($row['category_name']) ?></td>
                        <td><?= htmlspecialchars($row['subcategory_name']) ?></td>
                        <td>Rs. <?= $row['price'] ?></td>
                        <td><?= $row['stock'] ?></td>
                        <td>
                            <a href="javascript:void(0)" class="btn btn-edit edit-trigger"
                                data-id="<?= $row['product_id'] ?>"
                                data-name="<?= htmlspecialchars($row['product_name']) ?>"
                                data-cat="<?= $row['category_id'] ?>"
                                data-sub="<?= $row['subcategory_id'] ?>"
                                data-price="<?= $row['price'] ?>"
                                data-stock="<?= $row['stock'] ?>"
                                data-desc="<?= htmlspecialchars($row['description']) ?>">Edit</a>

                            <a href="admin_products.php?delete=<?= $row['product_id'] ?>"
                                class="btn btn-delete"
                                onclick="return confirm('Delete this product?')">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>

    <div id="addModal" class="modal">
        <div class="modal-content">
            <h3>Add Product</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="text" name="product_name" placeholder="Product Name" required>
                <select name="category_id" id="add_category" required>
                    <option value="">Select Category</option>
                    <?php mysqli_data_seek($categories_list, 0);
                    while ($c = mysqli_fetch_assoc($categories_list)): ?>
                        <option value="<?= $c['category_id'] ?>"><?= $c['category_name'] ?></option>
                    <?php endwhile; ?>
                </select>
                <select name="subcategory_id" id="add_subcategory" required>
                    <option value="">Select Subcategory</option>
                </select>
                <input type="number" name="price" placeholder="Price" required>
                <input type="number" name="stock" placeholder="Stock" required>
                <textarea name="description" placeholder="Description"></textarea>
                <input type="file" name="product_image" required>
                <button type="submit" name="add_product" class="btn btn-add">Add Product</button>
                <button type="button" class="btn" style="background:#666;" onclick="$('.modal').hide()">Cancel</button>
            </form>
        </div>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <h3>Edit Product</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update_p_id" id="edit_id">
                <input type="text" name="update_name" id="edit_name" required>
                <select name="update_category" id="edit_category" required>
                    <?php mysqli_data_seek($categories_list, 0);
                    while ($c = mysqli_fetch_assoc($categories_list)): ?>
                        <option value="<?= $c['category_id'] ?>"><?= $c['category_name'] ?></option>
                    <?php endwhile; ?>
                </select>
                <select name="update_subcategory" id="edit_subcategory" required></select>
                <input type="number" name="update_price" id="edit_price" required>
                <input type="number" name="update_stock" id="edit_stock" required>
                <textarea name="update_description" id="edit_desc"></textarea>
                <input type="file" name="update_image">
                <button type="submit" name="update_product" class="btn btn-edit">Update Product</button>
                <button type="button" class="btn" style="background:#666;" onclick="$('.modal').hide()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function loadSubcategories(categoryId, targetSelect, currentSubId = null) {
            $.ajax({
                url: 'fetch_subcategories.php',
                type: 'POST',
                data: {
                    category_id: categoryId
                },
                success: function(response) {
                    $(targetSelect).html(response);
                    if (currentSubId) $(targetSelect).val(currentSubId);
                }
            });
        }

        $('#add_category').change(function() {
            loadSubcategories($(this).val(), '#add_subcategory');
        });
        $('#edit_category').change(function() {
            loadSubcategories($(this).val(), '#edit_subcategory');
        });

        $('.edit-trigger').click(function() {
            const d = $(this).data();
            $('#edit_id').val(d.id);
            $('#edit_name').val(d.name);
            $('#edit_price').val(d.price);
            $('#edit_stock').val(d.stock);
            $('#edit_desc').val(d.desc);
            $('#edit_category').val(d.cat);
            loadSubcategories(d.cat, '#edit_subcategory', d.sub);
            $('#editModal').show();
        });
    </script>
</body>

</html>