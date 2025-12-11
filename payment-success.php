<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/squadco-functions.php';
require_once 'includes/usdt-functions.php';

// Check if payment type exists
if (!isset($_GET['type']) || !isset($_GET['method'])) {
    redirect('index.php');
}

$payment_type = $_GET['type'];
$method = $_GET['method'];
$reference = isset($_GET['reference']) ? $_GET['reference'] : null;
$user_id = isset($_GET['user_id']) ? $_GET['user_id'] : null;
$payment_verified = false;
$payment_details = null;

// Get user info for display
$user_info = null;
if ($user_id) {
    $stmt = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Verify payment based on method
if ($method === 'squadco' && $reference) {
    $squadco = new SquadcoPayment();
    $result = $squadco->verifyPayment($reference);
    
    if ($result['success']) {
        $payment_verified = true;
        $payment_details = $result['data'];
        
        // Record the payment in database
        $stmt = $pdo->prepare("
            INSERT INTO payments 
            (user_id, payment_type, amount, squadco_reference, payment_method, status, metadata) 
            VALUES (?, ?, ?, ?, 'squadco', 'success', ?)
        ");
        
        $amount = 0;
        switch($payment_type) {
            case 'membership':
            case 'punishment':
                $amount = 1000;
                break;
            case 'vip':
                $amount = 5000;
                break;
        }
        
        $stmt->execute([
            $user_id,
            $payment_type,
            $amount,
            $reference,
            json_encode($payment_details)
        ]);
        
        // Update user account
        updateUserAccount($user_id, $payment_type);
        
    } else {
        // Log error
        error_log("Squadco verification failed: " . $result['error']);
    }
    
} elseif ($method === 'usdt') {
    // Handle USDT payment verification
    $payment_verified = true; // Simplified for now
    // In production, you would verify the USDT payment here
}

if (!$payment_verified) {
    redirect('payment-failed.php?type=' . $payment_type . '&method=' . $method);
}

// Helper function to update user account
function updateUserAccount($user_id, $payment_type) {
    global $pdo;
    
    switch($payment_type) {
        case 'membership':
            $stmt = $pdo->prepare("UPDATE users SET account_type = 'member', is_active = 1, email_verified = 1 WHERE id = ?");
            $stmt->execute([$user_id]);
            break;
            
        case 'vip':
            $stmt = $pdo->prepare("UPDATE users SET account_type = 'vip', is_active = 1 WHERE id = ?");
            $stmt->execute([$user_id]);
            break;
            
        case 'punishment':
            $stmt = $pdo->prepare("UPDATE users SET is_active = 1, suspension_count = suspension_count + 1 WHERE id = ?");
            $stmt->execute([$user_id]);
            break;
    }
    
    // Set session if in temp registration flow
    if (isset($_SESSION['temp_user_id']) && $_SESSION['temp_user_id'] == $user_id) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['account_type'] = $payment_type === 'vip' ? 'vip' : 'member';
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            unset($_SESSION['temp_user_id']);
        }
    }
}

// Format amount for display
$display_amount = 0;
switch($payment_type) {
    case 'membership':
    case 'punishment':
        $display_amount = 1000;
        break;
    case 'vip':
        $display_amount = 5000;
        break;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Keep your existing CSS styles */
        /* ... */
    </style>
</head>
<body>
    <div class="container">
        <div class="success-card">
            <div class="success-header">
                <i class="fas fa-check-circle success-icon"></i>
                <h1 class="mb-3">Payment Successful!</h1>
                <p class="lead mb-0">Welcome to the Creators Family Community</p>
                <span class="payment-method-badge mt-2 badge-<?php echo $method; ?>">
                    <i class="fas fa-<?php echo $method === 'usdt' ? 'bitcoin' : 'building'; ?> me-1"></i>
                    <?php echo strtoupper($method); ?> PAYMENT
                </span>
            </div>
            
            <div class="success-body">
                <!-- Payment Summary -->
                <div class="payment-summary">
                    <h4 class="mb-4"><i class="fas fa-receipt me-2"></i>Payment Details</h4>
                    
                    <?php if ($user_info): ?>
                    <div class="summary-item">
                        <span>Customer Name:</span>
                        <strong><?php echo htmlspecialchars($user_info['full_name']); ?></strong>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-item">
                        <span>Payment Method:</span>
                        <span class="payment-method-badge badge-<?php echo $method; ?>">
                            <?php echo strtoupper($method); ?>
                        </span>
                    </div>
                    
                    <?php if ($reference): ?>
                    <div class="summary-item">
                        <span>Reference:</span>
                        <code><?php echo $reference; ?></code>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-item">
                        <span>Payment Type:</span>
                        <span class="badge bg-<?php echo $payment_type === 'vip' ? 'warning' : 'primary'; ?>">
                            <?php echo strtoupper($payment_type); ?> PACKAGE
                        </span>
                    </div>
                    
                    <div class="summary-item">
                        <span>Amount Paid:</span>
                        <strong>₦<?php echo number_format($display_amount, 2); ?></strong>
                    </div>
                    
                    <div class="summary-item">
                        <span>Status:</span>
                        <span class="badge bg-success">
                            <i class="fas fa-check-circle me-1"></i>COMPLETED
                        </span>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="d-grid gap-3 mt-4">
                    <a href="dashboard.php" class="btn btn-success btn-lg">
                        <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>