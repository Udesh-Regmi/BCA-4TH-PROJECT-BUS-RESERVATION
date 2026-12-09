<?php
// config/constants.php

$__appBaseUrl = getenv('APP_BASE_URL');
if ($__appBaseUrl === false || $__appBaseUrl === '') {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    $__appBaseUrl = $scheme . '://' . $host;
}
$__appBaseUrl = rtrim($__appBaseUrl, '/');

define('BASE_URL', $__appBaseUrl);
define('SITE_NAME', 'Nepal Bus Sewa');
define('ITEMS_PER_PAGE', 10);
define('HOME_BANNER_IMG_URL', BASE_URL . '/UI/gramhin-banner.jpeg');

unset($__appBaseUrl);
?>