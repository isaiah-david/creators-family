<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// ------------------------
// Security headers
// ------------------------
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: geolocation=(), microphone=(), camera=()");

if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'on') {
    header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit();
}

header("Strict-Transport-Security: max-age=31536000; includeSubDomains");

// ------------------------
// Start secure session
// ------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => true,
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'sid_length' => 128,
        'sid_bits_per_character' => 6
    ]);
}

// ------------------------
// Rate limiting
// ------------------------
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$lockFile = __DIR__ . '/../logs/login_attempts_' . md5($clientIp) . '.log';

function logFailedAttempt($lockFile) {
    if (file_exists($lockFile)) {
        $data = json_decode(file_get_contents($lockFile), true);
        $data['attempts']++;
        $data['timestamp'] = time();
    } else {
        $data = ['attempts' => 1, 'timestamp' => time()];
    }
    file_put_contents($lockFile, json_encode($data));
}

function clearFailedAttempts($lockFile) {
    if (file_exists($lockFile)) unlink($lockFile);
}

$attemptsData = file_exists($lockFile) ? json_decode(file_get_contents($lockFile), true) : ['attempts'=>0, 'timestamp'=>0];
if ($attemptsData['attempts'] >= MAX_LOGIN_ATTEMPTS && (time() - $attemptsData['timestamp']) < LOCKOUT_TIME) {
    $error = "Too many login attempts. Try again later.";
}

// ------------------------
// CSRF token
// ------------------------
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ------------------------
// POST Login Handling
// ------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {

    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid security token.";
        logFailedAttempt($lockFile);
    } elseif (empty($_POST['email']) || empty($_POST['password'])) {
        $error = "Please enter both email and password.";
        logFailedAttempt($lockFile);
    } else {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';

        // Verify Google reCAPTCHA
        $recaptcha_secret = '6LeslR0sAAAAAJG7bnexRFraduMcm8Nr9xFxQihE';
        $verify_response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret={$recaptcha_secret}&response={$recaptcha_response}");
        $response_data = json_decode($verify_response);

        if (!$response_data->success) {
            $error = "Captcha verification failed.";
            logFailedAttempt($lockFile);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_admin = TRUE");
            $stmt->execute([$email]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {
                if (!$admin['email_verified']) {
                    $error = "Admin account not verified.";
                    logFailedAttempt($lockFile);
                } elseif (!$admin['is_active']) {
                    $error = "Admin account deactivated.";
                    logFailedAttempt($lockFile);
                } else {
                    $_SESSION['user_id'] = $admin['id'];
                    $_SESSION['is_admin'] = true;
                    session_regenerate_id(true);

                    $logStmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, ip_address) VALUES (?, 'login', ?)");
                    $logStmt->execute([$admin['id'], $clientIp]);

                    clearFailedAttempts($lockFile);
                    redirect('index.php');
                }
            } else {
                $error = "Invalid admin credentials.";
                logFailedAttempt($lockFile);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; }
        .admin-login-card { background: white; border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); overflow: hidden; max-width: 400px; margin: auto; }
        .admin-login-header { background: #dc3545; color: white; padding: 30px; text-align: center; }
        .admin-login-body { padding: 30px; }
        .btn-admin { background: #dc3545; color: white; border: none; padding: 12px; }
        .security-notice { background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin-top: 20px; font-size: 0.9rem; }
    </style>
</head>
<body>
<div class="container">
    <div class="admin-login-card">
        <div class="admin-login-header">
            <h2><i class="fas fa-shield-alt me-2"></i>Admin Portal</h2>
            <p class="mb-0">Secure Administrator Access</p>
        </div>
        <div class="admin-login-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" class="form-control" name="email" required>
                </div>
                <div class="mb-3">
                    <label>Password</label>
                    <input type="password" class="form-control" name="password" required>
                </div>
                <div class="mb-3">
                    <div class="g-recaptcha" data-sitekey="6LeslR0sAAAAAFArDl5az3vLt4rw8sIwlZadcN3u"></div>
                </div>
                <button type="submit" class="btn btn-admin w-100"><i class="fas fa-sign-in-alt me-2"></i>Login</button>
            </form>
            <div class="security-notice">
                <i class="fas fa-exclamation-triangle me-2 text-warning"></i>
                <strong>Security Notice:</strong> Authorized personnel only.
            </div>
        </div>
    </div>
</div>
</body>
</html>
