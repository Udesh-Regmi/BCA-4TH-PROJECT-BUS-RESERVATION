<?php
// config/constants.php

require_once __DIR__ . '/env.php';

$__appBaseUrl = app_base_url();
$__appBaseUrl = rtrim($__appBaseUrl, '/');

define('BASE_URL', $__appBaseUrl);
define('SITE_NAME', 'Nepal Bus Sewa');
define('ITEMS_PER_PAGE', 10);
define('HOME_BANNER_IMG_URL', BASE_URL . '/UI/gramhin-banner.jpeg');

unset($__appBaseUrl);
