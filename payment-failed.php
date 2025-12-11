<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$reference = $_GET['reference'] ?? '';
$payment_type = $_GET['type'] ?? 'membership';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome@6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body text-center p-5">
                        <i class="fas fa-times-circle fa-5x text-danger mb-4"></i>
                        <h2 class="mb-3">Payment Failed</h2>
                        <p class="text-muted mb-4">
                            We couldn't process your payment. Please try again or contact support if the issue persists.
                        </p>
                        <div class="mb-4">
                            <p class="mb-1">Reference: <code><?php echo $reference; ?></code></p>
                            <p class="mb-0">Payment Type: <?php echo ucfirst($payment_type); ?></p>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="payment.php?type=<?php echo $payment_type; ?>" class="btn btn-primary">
                                <i class="fas fa-redo me-2"></i>Try Again
                            </a>
                            <a href="support.php" class="btn btn-outline-secondary">
                                <i class="fas fa-headset me-2"></i>Contact Support
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>