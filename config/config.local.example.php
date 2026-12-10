<?php
/**
 * InfinityFree / shared-hosting configuration template.
 *
 * Copy this file to config/config.local.php and fill in the values supplied
 * by your hosting control panel. Never commit config/config.local.php.
 *
 * config/config.local.php is read automatically by config/env.php. It is
 * protected from direct web access by config/.htaccess and the root .htaccess.
 */

return [
    'APP_ENV' => 'production',
    'APP_DEBUG' => '0',

    // Use the exact public URL. Include a subfolder only if the app is not at the domain root.
    'APP_BASE_URL' => 'https://your-subdomain.infinityfreeapp.com',

    // InfinityFree MySQL credentials from the control panel.
    'DB_HOST' => 'sqlXXX.infinityfree.com',
    'DB_PORT' => '3306',
    'DB_NAME' => 'if0_XXXXXXXX_bus_reservation',
    'DB_USER' => 'if0_XXXXXXXX',
    'DB_PASS' => 'your-database-password',
    'DB_SOCKET' => '',
    'DB_CHARSET' => 'utf8mb4',

    // eSewa configuration. Use the secret provided by eSewa.
    'ESEWA_PRODUCT_CODE' => 'EPAYTEST',
    'ESEWA_SECRET_KEY' => 'your-esewa-secret-key',
    'ESEWA_PAYMENT_URL' => 'https://rc-epay.esewa.com.np/api/epay/main/v2/form',

    // Optional. Defaults to the project logs directory, then the system temp dir.
    'LOG_DIR' => '',
];
