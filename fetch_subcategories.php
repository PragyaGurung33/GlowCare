<?php
@include 'config.php';
$cat_id = (int)$_POST['category_id'];
$subs = mysqli_query($conn, "SELECT * FROM subcategories WHERE category_id='$cat_id'");
echo '<option value="">Select Subcategory</option>';
while ($s = mysqli_fetch_assoc($subs)) {
    echo "<option value='{$s['subcategory_id']}'>{$s['subcategory_name']}</option>";
}
?>