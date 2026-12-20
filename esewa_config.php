<?php

define('ESEWA_MERCHANT_CODE', 'EPAYTEST');
define('ESEWA_SECRET', '8gBm/:&EnhH.1/q');

define(
    'ESEWA_PAYMENT_URL',
    'https://rc-epay.esewa.com.np/api/epay/main/v2/form'
);

define(
    'ESEWA_VERIFY_URL',
    'https://rc-epay.esewa.com.np/api/epay/transaction/status/'
);

/*
|--------------------------------------------------------------------------
| IMPORTANT
|--------------------------------------------------------------------------
| Because your project is:
| C:\xampp\htdocs\glowcare\
|
| Your URLs are:
| http://localhost/glowcare/
|
*/

define('WEBSITE_URL', 'http://localhost/glowcare/');

define(
    'ESEWA_SUCCESS_URL',
    WEBSITE_URL . 'esewa/esewa_callback.php'
);

define(
    'ESEWA_FAILURE_URL',
    WEBSITE_URL . 'esewa/esewa_callback.php?status=failed'
);

define('ESEWA_DEBUG', true);

?>