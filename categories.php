<?php
@include 'config.php';
session_start();
// -------------------- CATEGORY --------------------
if (isset($_POST['add_category'])) {
    $name = mysqli_real_escape_string($conn, $_POST['category_name']);
    mysqli_query($conn, "INSERT INTO categories(category_name) VALUES('$name')");
    header("location: categories.php");
    exit;
}
if (isset($_POST['update_category'])) {
    $id = (int)$_POST['category_id'];
    $name = mysqli_real_escape_string($conn, $_POST['category_name']);
    mysqli_query($conn, "UPDATE categories SET category_name='$name' WHERE category_id=$id");
    header("location: categories.php");
    exit;
}
if (isset($_GET['delete_cat'])) {
    $id = (int)$_GET['delete_cat'];
    mysqli_query($conn, "DELETE FROM categories WHERE category_id=$id");
    header("location: categories.php");
    exit;
}

// -------------------- SUBCATEGORY --------------------
if (isset($_POST['add_subcategory'])) {
    $category_id = (int)$_POST['category_id'];
    $name = mysqli_real_escape_string($conn, $_POST['subcategory_name']);
    mysqli_query($conn, "INSERT INTO subcategories(category_id, subcategory_name) VALUES('$category_id', '$name')");
    header("location: categories.php");
    exit;
}
if (isset($_POST['update_subcategory'])) {
    $id = (int)$_POST['subcategory_id'];
    $category_id = (int)$_POST['category_id'];
    $name = mysqli_real_escape_string($conn, $_POST['subcategory_name']);
    mysqli_query($conn, "UPDATE subcategories SET category_id='$category_id', subcategory_name='$name' WHERE subcategory_id=$id");
    header("location: categories.php");
    exit;
}
if (isset($_GET['delete_sub'])) {
    $id = (int)$_GET['delete_sub'];
    mysqli_query($conn, "DELETE FROM subcategories WHERE subcategory_id=$id");
    header("location: categories.php");
    exit;
}

// Fetch all categories and subcategories
$categories = mysqli_query($conn, "SELECT * FROM categories");
$subcategories = mysqli_query($conn, "
    SELECT subcategories.*, categories.category_name 
    FROM subcategories 
    JOIN categories ON subcategories.category_id = categories.category_id 
    ORDER BY subcategory_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Categories & Subcategories</title>
    <link rel="stylesheet" href="css/admin_style.css">

    <style>
        body {
            font-family: 'Rubik', sans-serif;
            background-color: #f5f5f5;
            padding: 10px;
        }

        h2 {
            margin-top: 15px;
            font-size: 1.8rem;
            color: #333;
            text-transform: uppercase;
            text-align: center;
        }

        /* ============ Forms ============ */
        form {
            max-width: 40rem;
            margin: 1rem auto;
            background-color: #fff;
            padding: 1rem;
            border-radius: .4rem;
            box-shadow: 0 .2rem .5rem rgba(0, 0, 0, .1);
            border: .1rem solid #333;
            font-size: 1.2rem;
        }

        form input[type="text"],
        form select {
            width: calc(50% - 8px);
            padding: .6rem;
            margin-bottom: .6rem;
            border-radius: .3rem;
            border: .1rem solid #333;
            font-size: 1.2rem;
            color: #333;
            background-color: #eee;
        }

        form button {
            padding: .6rem 1.5rem;
            font-size: 1.2rem;
            border-radius: .3rem;
            background-color: #e84393;
            color: #fff;
            cursor: pointer;
            border: none;
            margin-top: .6rem;
            transition: .3s;
        }

        form button:hover {
            background-color: #333;
        }

        /* ============ Tables ============ */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background-color: #fff;
            border-radius: .3rem;
            overflow: hidden;
            box-shadow: 0 .2rem .5rem rgba(0, 0, 0, .1);
            font-size: 1.1rem;
        }

        table th,
        table td {
            padding: .5rem .7rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        table th {
            background-color: #f5f5f5;
            color: #e84393;
            font-weight: 600;
        }

        table tr:hover {
            background-color: #eee;
        }

        /* Buttons in table */
        table td button {
            padding: .3rem .7rem;
            border-radius: .3rem;
            font-weight: 500;
            font-size: 1.1rem;
            margin-right: .2rem;
            border: none;
            cursor: pointer;
            transition: .3s;
        }

        table td button.edit-btn {
            background-color: #e84393;
            color: #fff;
        }

        table td button.edit-btn:hover {
            opacity: 0.9;
        }

        table td a.delete-btn,
        table td button.delete-btn {
            background-color: #c0392b;
            color: #fff;
            padding: .3rem .7rem;
            border-radius: .3rem;
            text-decoration: none;
            transition: .3s;
        }

        table td a.delete-btn:hover,
        table td button.delete-btn:hover {
            opacity: 0.9;
        }

        /* Responsive */
        @media (max-width:768px) {

            form input[type="text"],
            form select {
                width: 100%;
            }

            table th,
            table td {
                font-size: 1rem;
                padding: .4rem .5rem;
            }

            table td button,
            table td a.delete-btn {
                font-size: 1rem;
                padding: .3rem .6rem;
            }
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: #fff;
            margin: 10% auto;
            padding: 1.5rem;
            border-radius: .3rem;
            max-width: 500px;
            box-shadow: 0 0 10px rgba(0, 0, 0, .3);
            position: relative;
        }

        .close-btn {
            position: absolute;
            top: 0.5rem;
            right: 1rem;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            color: #333;
        }

        .modal input,
        .modal select,
        .modal button {
            width: 100%;
            padding: .5rem;
            margin: .5rem 0;
            font-size: 1rem;
        }

        .modal button {
            background-color: #e84393;
            color: #fff;
            border: none;
            cursor: pointer;
        }

        .modal button:hover {
            background-color: #333;
        }

        /* Add buttons outside table */
        .add-btn {
            background-color: #e84393;
            color: #fff;
            padding: .5rem 1rem;
            border: none;
            border-radius: .3rem;
            cursor: pointer;
            margin-bottom: 1rem;
            transition: .3s;
        }

        .add-btn:hover {
            background-color: #333;
        }
    </style>
</head>

<body>

    <?php @include 'admin_header.php'; ?>

    <h2>Categories</h2>
    <button class="add-btn" onclick="openModal('addCategoryModal')">+ Add Category</button>
    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Action</th>
        </tr>
        <?php mysqli_data_seek($categories, 0);
        while ($cat = mysqli_fetch_assoc($categories)): ?>
            <tr>
                <td><?= $cat['category_id'] ?></td>
                <td><?= htmlspecialchars($cat['category_name']) ?></td>
                <td>
                    <button class="edit-btn" onclick="openEditCategoryModal(<?= $cat['category_id'] ?>,'<?= htmlspecialchars($cat['category_name']) ?>')">Edit</button>
                    <a class="delete-btn" href="categories.php?delete_cat=<?= $cat['category_id'] ?>" onclick="return confirm('Delete this category?')">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

    <h2>Subcategories</h2>
    <button class="add-btn" onclick="openModal('addSubcategoryModal')">+ Add Subcategory</button>
    <table>
        <tr>
            <th>ID</th>
            <th>Category</th>
            <th>Subcategory</th>
            <th>Action</th>
        </tr>
        <?php mysqli_data_seek($subcategories, 0);
        while ($sub = mysqli_fetch_assoc($subcategories)): ?>
            <tr>
                <td><?= $sub['subcategory_id'] ?></td>
                <td><?= htmlspecialchars($sub['category_name']) ?></td>
                <td><?= htmlspecialchars($sub['subcategory_name']) ?></td>
                <td>
                    <button class="edit-btn" onclick="openEditSubModal(<?= $sub['subcategory_id'] ?>,<?= $sub['category_id'] ?>,'<?= htmlspecialchars($sub['subcategory_name']) ?>')">Edit</button>
                    <a class="delete-btn" href="categories.php?delete_sub=<?= $sub['subcategory_id'] ?>" onclick="return confirm('Delete this subcategory?')">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

    <!-- Add Category Modal -->
    <div id="addCategoryModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('addCategoryModal')">&times;</span>
            <h3>Add Category</h3>
            <form method="POST">
                <input type="text" name="category_name" placeholder="Category Name" required>
                <button name="add_category">Add</button>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div id="editCategoryModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('editCategoryModal')">&times;</span>
            <h3>Edit Category</h3>
            <form method="POST">
                <input type="hidden" name="category_id" id="edit_category_id">
                <input type="text" name="category_name" id="edit_category_name" required>
                <button name="update_category">Update</button>
            </form>
        </div>
    </div>

    <!-- Add Subcategory Modal -->
    <div id="addSubcategoryModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('addSubcategoryModal')">&times;</span>
            <h3>Add Subcategory</h3>
            <form method="POST">
                <select name="category_id" required>
                    <option value="">Select Category</option>
                    <?php mysqli_data_seek($categories, 0);
                    while ($cat = mysqli_fetch_assoc($categories)): ?>
                        <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <input type="text" name="subcategory_name" placeholder="Subcategory Name" required>
                <button name="add_subcategory">Add</button>
            </form>
        </div>
    </div>

    <!-- Edit Subcategory Modal -->
    <div id="editSubModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('editSubModal')">&times;</span>
            <h3>Edit Subcategory</h3>
            <form method="POST">
                <input type="hidden" name="subcategory_id" id="edit_sub_id">
                <select name="category_id" id="edit_sub_category_id" required>
                    <?php mysqli_data_seek($categories, 0);
                    while ($cat = mysqli_fetch_assoc($categories)): ?>
                        <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <input type="text" name="subcategory_name" id="edit_sub_name" required>
                <button name="update_subcategory">Update</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) {
            document.getElementById(id).style.display = 'block';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function openEditCategoryModal(id, name) {
            document.getElementById('edit_category_id').value = id;
            document.getElementById('edit_category_name').value = name;
            openModal('editCategoryModal');
        }

        function openEditSubModal(id, cat_id, name) {
            document.getElementById('edit_sub_id').value = id;
            document.getElementById('edit_sub_name').value = name;
            document.getElementById('edit_sub_category_id').value = cat_id;
            openModal('editSubModal');
        }

        // Close modal if click outside content
        window.onclick = function(event) {
            document.querySelectorAll('.modal').forEach(modal => {
                if (event.target == modal) modal.style.display = 'none';
            });
        }
    </script>
</body>

</html>