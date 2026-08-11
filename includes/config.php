<?php
// includes/config.php
// -------------------------------------------------------
// Edit DB_HOST, DB_NAME, DB_USER, DB_PASS as needed.
// -------------------------------------------------------

define('DB_HOST',   'localhost');
define('DB_NAME',   'gated_community');
define('DB_USER',   'root');
define('DB_PASS',   '');
define('DB_CHARSET','utf8mb4');

define('APP_NAME',  'GateSentry');
define('APP_URL',   'http://localhost/visitor'); // no trailing slash
define('QR_VALID_MINUTES', 120); // QR expires 2 hours after creation

// Timezone
date_default_timezone_set('Asia/Kuala_Lumpur');

// Error display (set false in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
