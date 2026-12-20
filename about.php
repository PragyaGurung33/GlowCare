<?php

@include 'config.php';

session_start();


$user_id = $_SESSION['user_id'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>about</title>

   
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

   
   <link rel="stylesheet" href="css/style.css">

</head>
<body>
   
<?php @include 'header.php'; ?>

<section class="about">

    <div class="flex">

        <div class="image">
            <img src="about-img-1.jpg" alt="">
        </div>

        <div class="content">
            <h3>why choose us?</h3>
            <p> Formulations are backed by industry experience and carefully chosen, science-supported ingredients, all created with a specific purpose to deliver visible results and improve skin health.</p>
            <a href="shop.php" class="btn">shop now</a>
        </div>

    </div>

    <div class="flex">

        <div class="content">
            <h3>what we provide?</h3>
            <p> It offers a comprehensive selection of skincare products, including cleansers, toners, moisturizers, acne treatments, eye creams, and sunscreen.</p>
            <a href="contact.php" class="btn">contact us</a>
        </div>

        <div class="image">
            <img src="about-img-2.jpg" alt="">
        </div>

    </div>

    <div class="flex">

        <div class="image">
            <img src="about-img-3.jpg" alt="">
        </div>

        <div class="content">
            <h3>who we are?</h3>
            <p>An online store that curates and sells authentic Korean skincare and beauty products from popular brands like COSRX, ANUA.</p>
        </div>

    </div>

</section>

<?php @include 'footer.php'; ?>

<script src="js/script.js"></script>

</body>
</html>