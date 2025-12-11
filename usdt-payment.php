<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/usdt-functions.php';

// Check if payment ID is provided
if (!isset($_GET['payment_id']) || !isset($_SESSION['usdt_payment_id'])) {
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
    redirect('payment-success.php?type=' . $payment['payment_type'] . '&method=usdt');
}

// Handle payment confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transaction_hash'])) {
    $transaction_hash = trim($_POST['transaction_hash']);
    
    if (!empty($transaction_hash)) {
        $usdt_payment->updateWithTransactionHash($payment_id, $transaction_hash);
        $usdt_payment->logAction($payment_id, 'hash_submitted', ['hash' => $transaction_hash]);
        
        redirect('usdt-confirmation.php?payment_id=' . $payment_id);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>USDT Payment - <?php echo SITE_NAME; ?></title>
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
        .payment-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-width: 800px;
            margin: 0 auto;
        }
        .payment-header {
            background: linear-gradient(135deg, #26A17B 0%, #1B8764 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .payment-body { padding: 30px; }
        .wallet-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
        }
        .qr-container {
            text-align: center;
            margin: 25px 0;
            padding: 20px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .qr-code {
            max-width: 250px;
            margin: 0 auto 20px;
        }
        .wallet-address {
            background: #e9ecef;
            border-radius: 8px;
            padding: 15px;
            font-family: monospace;
            font-size: 16px;
            word-break: break-all;
            margin: 20px 0;
        }
        .copy-btn {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .copy-btn:hover {
            transform: scale(1.05);
        }
        .step {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 15px;
            background: #f8f9ff;
            border-radius: 8px;
            border-left: 4px solid #26A17B;
        }
        .step-number {
            background: #26A17B;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: bold;
        }
        .btn-usdt {
            background: linear-gradient(135deg, #26A17B 0%, #1B8764 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            font-size: 1.1rem;
        }
        .timer {
            font-size: 2.5rem;
            font-weight: bold;
            color: #26A17B;
            text-align: center;
            margin: 20px 0;
        }
        .amount-box {
            background: linear-gradient(135deg, #26A17B 0%, #1B8764 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 25px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="payment-card">
        <div class="payment-header">
            <h2><i class="fab fa-usdt me-2"></i>USDT Payment</h2>
            <p class="mb-0">Send exact amount to complete your payment</p>
        </div>

        <div class="payment-body">
            <!-- Payment Details -->
            <div class="amount-box">
                <h4 class="mb-2">Amount to Send</h4>
                <h1 class="mb-0">$<?php echo number_format($payment['amount'], 2); ?> USDT</h1>
                <p class="mb-0 mt-2">Equivalent to ₦<?php echo number_format($payment['amount'] * 150, 2); ?></p>
            </div>

            <!-- Countdown Timer -->
            <div class="text-center mb-4">
                <p class="text-muted mb-2">Complete payment within</p>
                <div class="timer" id="countdown">30:00</div>
                <small class="text-danger">Payment expires in <span id="expiryTime"></span></small>
            </div>

            <!-- QR Code -->
            <div class="qr-container">
                <h5 class="mb-3"><i class="fas fa-qrcode me-2"></i>Scan QR Code</h5>
                <?php if (file_exists(USDT_QR_CODE_PATH)): ?>
                <img src="<?php echo USDT_QR_CODE_PATH; ?>" alt="USDT QR Code" class="img-fluid qr-code">
                <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    QR Code not found. Please send manually to the address below.
                </div>
                <?php endif; ?>
            </div>

            <!-- Wallet Address -->
            <div class="wallet-info">
                <h5 class="mb-3"><i class="fas fa-wallet me-2"></i>Send to this Address</h5>
                <div class="wallet-address d-flex justify-content-between align-items-center">
                    <span id="walletAddress"><?php echo USDT_WALLET_ADDRESS; ?></span>
                    <button class="btn btn-sm btn-outline-primary copy-btn" onclick="copyToClipboard()">
                        <i class="fas fa-copy me-1"></i>Copy
                    </button>
                </div>
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Important:</strong> Send only USDT (ERC20, BEP20, or TRC20). 
                    Sending other cryptocurrencies may result in permanent loss.
                </div>
            </div>

            <!-- Steps -->
            <div class="steps-container mb-4">
                <h5 class="mb-3"><i class="fas fa-list-ol me-2"></i>How to Pay</h5>
                
                <div class="step">
                    <div class="step-number">1</div>
                    <div>
                        <strong>Open your crypto wallet</strong>
                        <p class="mb-0 small text-muted">Open Trust Wallet, MetaMask, Binance, etc.</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">2</div>
                    <div>
                        <strong>Scan QR code or copy address</strong>
                        <p class="mb-0 small text-muted">Use the QR code or copy wallet address above</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">3</div>
                    <div>
                        <strong>Send exact amount</strong>
                        <p class="mb-0 small text-muted">Send exactly $<?php echo number_format($payment['amount'], 2); ?> USDT</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">4</div>
                    <div>
                        <strong>Submit transaction hash</strong>
                        <p class="mb-0 small text-muted">Enter your transaction hash below after sending</p>
                    </div>
                </div>
            </div>

            <!-- Transaction Hash Form -->
            <form method="POST" id="transactionForm">
                <div class="mb-3">
                    <label for="transaction_hash" class="form-label">
                        <i class="fas fa-hashtag me-1"></i>Transaction Hash (TXID)
                    </label>
                    <input type="text" class="form-control" id="transaction_hash" 
                           name="transaction_hash" required 
                           placeholder="0x... (Enter your transaction hash here)">
                    <div class="form-text">
                        Find this in your wallet's transaction history after sending USDT
                    </div>
                </div>
                
                <button type="submit" class="btn btn-usdt w-100 btn-lg">
                    <i class="fas fa-paper-plane me-2"></i>I Have Made the Payment
                </button>
            </form>

            <div class="text-center mt-4">
                <p class="text-muted small">
                    <i class="fas fa-clock me-1"></i>
                    Confirmation typically takes 2-10 minutes depending on network
                </p>
                <a href="payment.php?type=<?php echo $payment['payment_type']; ?>" 
                   class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>Choose Different Payment Method
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Countdown timer (30 minutes)
let timeLeft = 30 * 60; // 30 minutes in seconds
const countdownElement = document.getElementById('countdown');
const expiryTimeElement = document.getElementById('expiryTime');

function updateTimer() {
    const minutes = Math.floor(timeLeft / 60);
    const seconds = timeLeft % 60;
    
    countdownElement.textContent = 
        minutes.toString().padStart(2, '0') + ':' + 
        seconds.toString().padStart(2, '0');
    
    // Update expiry time
    const expiry = new Date(Date.now() + timeLeft * 1000);
    expiryTimeElement.textContent = expiry.toLocaleTimeString();
    
    if (timeLeft <= 0) {
        clearInterval(timerInterval);
        alert('Payment time has expired. Please restart the payment process.');
        window.location.href = 'payment.php?type=<?php echo $payment['payment_type']; ?>';
    }
    
    timeLeft--;
}

const timerInterval = setInterval(updateTimer, 1000);
updateTimer();

// Copy wallet address to clipboard
function copyToClipboard() {
    const walletAddress = document.getElementById('walletAddress').textContent;
    navigator.clipboard.writeText(walletAddress).then(() => {
        const btn = event.target.closest('button');
        const originalHTML = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check me-1"></i>Copied!';
        btn.classList.remove('btn-outline-primary');
        btn.classList.add('btn-success');
        
        setTimeout(() => {
            btn.innerHTML = originalHTML;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-primary');
        }, 2000);
    });
}

// Auto-refresh page every 60 seconds to check for confirmation
setTimeout(() => {
    window.location.reload();
}, 60000);
</script>
</body>
</html>