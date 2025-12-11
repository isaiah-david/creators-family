<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'bitpi_creators');
define('DB_USER', 'root');
define('DB_PASS', '');

// Squadco configuration - Get these from your Squadco dashboard
define('SQUADCO_PUBLIC_KEY', 'pk_f16b939ee34632cab2c91aaa5b70b036a7fcf9cc');
define('SQUADCO_SECRET_KEY', 'sk_f16b939ee34632cad6c863df4711a547b3929bcc');
define('SQUADCO_BASE_URL', 'https://api.squadco.com');

// USDT Configuration
define('USDT_WALLET_ADDRESS', 'YOUR_USDT_WALLET_ADDRESS_HERE');
define('USDT_QR_CODE_PATH', 'assets/usdt-qr.png'); // Path to your QR code image
define('USDT_CONFIRMATION_THRESHOLD', 3); // Number of confirmations required

// Site configuration
define('SITE_URL', 'http://localhost/bitpi-creators');
define('SITE_NAME', 'Creators Family');
define('SITE_EMAIL', 'support@bitpicreators.com');

// Trial days
define('TRIAL_DAYS', 3);

// Enable debug mode
define('DEBUG_MODE', true);

// Initialize session
session_start();

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database Connection failed: " . $e->getMessage());
}