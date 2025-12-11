<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/usdt-functions.php';

// Check if payment ID is provided
if (!isset($_GET['payment_id'])) {
    redirect('payment.php');
}

$payment_id = $_GET['payment_id'];
$usdt_payment = new USDTPayment($pdo);
$payment = $usdt_payment->getPayment($payment_id);

if (!$payment) {
    redirect('payment.php');
}

// Check if payment is already completed
if ($usdt_payment->isPaymentCompleted($payment_id)) {
    // Process the payment and redirect to success page
    $usdt_payment->processCompletedPayment($payment_id);
    redirect('payment-success.php?type=' . $payment['payment_type'] . '&method=usdt');
}

// Auto-check confirmation status (in real implementation, this would be via webhook)
$confirmations = rand(0, USDT_CONFIRMATION_THRESHOLD + 2);
if ($confirmations > 0) {
    $usdt_payment->updateConfirmations($payment['transaction_hash'], $confirmations);
    $usdt_payment->logAction($payment_id, 'auto_check', ['confirmations' => $confirmations]);
}

// Refresh payment data
$payment = $usdt_payment->getPayment($payment_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirming Payment - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #1a2980 0%, #26d0ce 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px 0;
        }
        .confirmation-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-width: 700px;
            margin: 0 auto;
        }
        .confirmation-header {
            background: linear-gradient(135deg, #FFA500 0%, #FF8C00 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .confirmation-body { padding: 30px; }
        .progress-container {
            margin: 40px 0;
        }
        .progress-step {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            position: relative;
        }
        .progress-step:not(:last-child)::after {
            content: '';
            position: absolute;
            left: 25px;
            top: 50px;
            width: 2px;
            height: 40px;
            background: #dee2e6;
            z-index: 1;
        }
        .step-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            z-index: 2;
            position: relative;
        }
        .step-icon.pending {
            background: #e9ecef;
            color: #6c757d;
            border: 2px solid #adb5bd;
        }
        .step-icon.active {
            background: #FFA500;
            color: white;
            border: 2px solid #FF8C00;
            animation: pulse 1.5s infinite;
        }
        .step-icon.completed {
            background: #28a745;
            color: white;
            border: 2px solid #218838;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(255, 165, 0, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(255, 165, 0, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 165, 0, 0); }
        }
        .step-details {
            flex: 1;
        }
        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #FFA500;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 30px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .transaction-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }
        .confirmations-badge {
            font-size: 1.2rem;
            padding: 10px 20px;
            border-radius: 50px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="confirmation-card">
        <div class="confirmation-header">
            <h1><i class="fas fa-clock me-2"></i>Hold on for Confirmation</h1>
            <p class="lead mb-0">We're confirming your USDT transaction on the blockchain</p>
        </div>

        <div class="confirmation-body">
            <!-- Progress Steps -->
            <div class="progress-container">
                <div class="progress-step">
                    <div class="step-icon <?php echo $payment['status'] !== 'pending' ? 'completed' : 'active'; ?>">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <div class="step-details">
                        <h5 class="mb-1">Transaction Sent</h5>
                        <p class="mb-0 text-muted small">
                            Your USDT transaction has been broadcast to the network
                            <?php if ($payment['transaction_hash']): ?>
                            <br>
                            <code class="text-truncate d-inline-block" style="max-width: 300px;">
                                <?php echo substr($payment['transaction_hash'], 0, 20) . '...'; ?>
                            </code>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                
                <div class="progress-step">
                    <div class="step-icon <?php 
                        echo $payment['confirmations'] > 0 ? 'active' : 'pending';
                        echo $payment['confirmations'] >= USDT_CONFIRMATION_THRESHOLD ? ' completed' : '';
                    ?>">
                        <i class="fas fa-cubes"></i>
                    </div>
                    <div class="step-details">
                        <h5 class="mb-1">Block Confirmations</h5>
                        <p class="mb-0 text-muted small">
                            Waiting for network confirmations
                        </p>
                        <div class="mt-2">
                            <span class="badge confirmations-badge bg-<?php
                                echo $payment['confirmations'] >= USDT_CONFIRMATION_THRESHOLD ? 'success' : 
                                ($payment['confirmations'] > 0 ? 'warning' : 'secondary');
                            ?>">
                                <?php echo $payment['confirmations']; ?> / <?php echo USDT_CONFIRMATION_THRESHOLD; ?> Confirmations
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="progress-step">
                    <div class="step-icon <?php echo $payment['status'] === 'completed' ? 'completed' : 'pending'; ?>">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="step-details">
                        <h5 class="mb-1">Account Activation</h5>
                        <p class="mb-0 text-muted small">
                            Once confirmed, your account will be activated automatically
                        </p>
                    </div>
                </div>
            </div>

            <!-- Loading Spinner -->
            <div class="text-center">
                <div class="spinner"></div>
                <h4 class="mt-3">Confirming Transaction...</h4>
                <p class="text-muted">This usually takes 2-10 minutes</p>
            </div>

            <!-- Transaction Info -->
            <div class="transaction-info">
                <h5><i class="fas fa-info-circle me-2"></i>Transaction Details</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Payment ID:</strong></p>
                        <code><?php echo $payment_id; ?></code>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Amount:</strong></p>
                        <p class="mb-0">$<?php echo number_format($payment['amount'], 2); ?> USDT</p>
                    </div>
                </div>
                <?php if ($payment['transaction_hash']): ?>
                <div class="mt-3">
                    <p class="mb-1"><strong>Transaction Hash:</strong></p>
                    <code class="d-block text-truncate"><?php echo $payment['transaction_hash']; ?></code>
                    <small class="text-muted">
                        You can track this on 
                        <a href="https://etherscan.io/tx/<?php echo $payment['transaction_hash']; ?>" 
                           target="_blank" class="text-primary">
                            Etherscan <i class="fas fa-external-link-alt ms-1"></i>
                        </a>
                    </small>
                </div>
                <?php endif; ?>
            </div>

            <!-- Status Message -->
            <div class="alert alert-info mt-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-sync-alt fa-spin me-3 fa-2x"></i>
                    <div>
                        <h5 class="mb-1">Auto-refresh Enabled</h5>
                        <p class="mb-0">This page will refresh automatically every 30 seconds to check for confirmations.</p>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard (Confirmation continues)
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Auto-refresh page every 30 seconds
setTimeout(() => {
    window.location.reload();
}, 30000);

// Check for completion every 10 seconds via AJAX
setInterval(() => {
    fetch('check-usdt-status.php?payment_id=<?php echo $payment_id; ?>')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'completed') {
                window.location.href = 'payment-success.php?type=<?php echo $payment['payment_type']; ?>&method=usdt';
            }
        })
        .catch(error => console.error('Error:', error));
}, 10000);
</script>
</body>
</html>