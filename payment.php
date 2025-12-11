<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/squadco-functions.php';
require_once 'includes/usdt-functions.php';

// Check if user is in payment flow
if (!isset($_SESSION['temp_user_id']) && !isLoggedIn()) {
    redirect('register.php');
}

$user_id = isset($_SESSION['temp_user_id']) ? $_SESSION['temp_user_id'] : $_SESSION['user_id'];
$payment_type = isset($_GET['type']) ? $_GET['type'] : 'membership';

// Get user info
$user_email = '';
$user_name = '';
if (isset($_SESSION['temp_user_id'])) {
    $stmt = $pdo->prepare("SELECT email, full_name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_email = $user ? $user['email'] : '';
    $user_name = $user ? $user['full_name'] : '';
} elseif (isLoggedIn()) {
    $user = getUserData($user_id);
    $user_email = $user['email'];
    $user_name = $user['full_name'];
}

// Payment Types
$payment_config = [
    'membership' => [
        'name' => 'Membership Fee',
        'amount' => 100000, // ₦1000 in kobo (Squadco expects amount in kobo)
        'amount_display' => 1000, // ₦1000 for display
        'amount_usd' => 6.67, // Approximately $6.67
        'description' => 'One-time membership fee for BitPi Creators'
    ],
    'vip' => [
        'name' => 'VIP Package',
        'amount' => 500000, // ₦5000 in kobo
        'amount_display' => 5000, // ₦5000 for display
        'amount_usd' => 33.33, // Approximately $33.33
        'description' => 'VIP membership with premium features'
    ],
    'punishment' => [
        'name' => 'Reactivation Fee',
        'amount' => 100000, // ₦1000 in kobo
        'amount_display' => 1000, // ₦1000 for display
        'amount_usd' => 6.67, // Approximately $6.67
        'description' => 'Account reactivation fee'
    ]
];

if (!isset($payment_config[$payment_type])) {
    $payment_type = 'membership';
}

$payment = $payment_config[$payment_type];

// Handle USDT payment initiation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method']) && $_POST['payment_method'] === 'usdt') {
    $usdt_payment = new USDTPayment($pdo);
    $usdt_data = $usdt_payment->createPayment(
        $user_id,
        $payment_type,
        $payment['amount_usd']
    );
    
    $_SESSION['usdt_payment_id'] = $usdt_data['payment_id'];
    $_SESSION['usdt_reference'] = $usdt_data['reference'];
    
    redirect('usdt-payment.php?payment_id=' . $usdt_data['payment_id']);
}

// Generate unique reference for Squadco
$squadco_reference = SquadcoPayment::generateReference();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Squadco Widget Script -->
    <script src="https://checkout.squadco.com/widget/squad.min.js"></script>

    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .payment-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 600px;
            margin: 0 auto;
        }
        .payment-header {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .payment-body { padding: 30px; }
        .payment-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .payment-method-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .payment-method-card:hover {
            border-color: #4361ee;
            background-color: #f8f9ff;
        }
        .payment-method-card.active {
            border-color: #4361ee;
            background-color: #eef2ff;
        }
        .payment-method-icon {
            font-size: 24px;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            margin-right: 15px;
        }
        .btn-squadco {
            background: linear-gradient(135deg, #00BFA6 0%, #00897B 100%);
            color: white;
            border: none;
            padding: 12px;
        }
        .btn-usdt {
            background: linear-gradient(135deg, #26A17B 0%, #1B8764 100%);
            color: white;
            border: none;
            padding: 12px;
        }
        .usdt-rate {
            font-size: 0.9em;
            color: #6c757d;
        }
        .alert {
            animation: fadeIn 0.5s;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .hidden {
            display: none;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="payment-card">
        <div class="payment-header">
            <h2><i class="fas fa-credit-card me-2"></i>Payment Options</h2>
            <p class="mb-0">Choose your preferred payment method</p>
        </div>

        <div class="payment-body">
            <div class="payment-details">
                <h5>Order Summary</h5>
                <div class="d-flex justify-content-between mb-2">
                    <span>Item:</span>
                    <strong><?php echo $payment['name']; ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Description:</span>
                    <span class="text-end"><?php echo $payment['description']; ?></span>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <span>Amount (NGN):</span>
                    <strong>₦<?php echo number_format($payment['amount_display'], 2); ?></strong>
                </div>
                <div class="d-flex justify-content-between mt-1">
                    <span>Amount (USDT):</span>
                    <strong class="text-success">$<?php echo number_format($payment['amount_usd'], 2); ?></strong>
                </div>
                <?php if ($user_name): ?>
                <div class="mt-3 pt-3 border-top">
                    <small class="text-muted">
                        <i class="fas fa-user me-1"></i>
                        Paying as: <?php echo htmlspecialchars($user_name); ?>
                    </small>
                </div>
                <?php endif; ?>
            </div>

            <h5 class="mb-3">Select Payment Method</h5>
            
            <!-- Squadco Payment Method -->
            <div class="payment-method-card" id="squadco-method">
                <div class="d-flex align-items-center">
                    <div class="payment-method-icon bg-success text-white">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="mb-1">Pay with Squadco</h6>
                        <p class="mb-0 text-muted small">Bank Transfer, Card, USSD, etc.</p>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="payment_method" 
                               value="squadco" id="squadcoRadio" checked>
                    </div>
                </div>
            </div>

            <!-- USDT Payment Method -->
            <div class="payment-method-card" id="usdt-method">
                <div class="d-flex align-items-center">
                    <div class="payment-method-icon bg-info text-white">
                        <i class="fab fa-bitcoin"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="mb-1">Pay with USDT</h6>
                        <p class="mb-0 text-muted small">Tether (ERC20, BEP20, TRC20)</p>
                        <p class="mb-0 usdt-rate">$1 USDT = ₦150</p>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="payment_method" 
                               value="usdt" id="usdtRadio">
                    </div>
                </div>
            </div>

            <!-- Payment Forms -->
            <form method="POST" id="usdtForm" class="mt-4 hidden">
                <input type="hidden" name="payment_method" value="usdt">
                <input type="hidden" name="payment_type" value="<?php echo $payment_type; ?>">
                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                
                <button type="submit" class="btn btn-usdt w-100" id="usdtBtn">
                    <i class="fab fa-usdt me-2"></i>Continue with USDT Payment
                </button>

                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle me-2"></i>
                    You will be redirected to a page with wallet details to complete your USDT payment.
                </div>
            </form>

            <!-- Squadco Payment Button (Direct) -->
            <div class="mt-4" id="squadcoSection">
                <button type="button" class="btn btn-squadco w-100" onclick="initializeSquadcoPayment()" id="squadcoBtn">
                    <i class="fas fa-lock me-2"></i>Proceed to Squadco Payment
                </button>
                
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle me-2"></i>
                    You will be redirected to Squadco's secure payment page.
                </div>
            </div>

            <div class="text-center mt-4">
                <p class="text-muted small">
                    <i class="fas fa-shield-alt me-1"></i>
                    All payments are secure and encrypted
                </p>
                <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const squadcoMethod = document.getElementById('squadco-method');
    const usdtMethod = document.getElementById('usdt-method');
    const squadcoRadio = document.getElementById('squadcoRadio');
    const usdtRadio = document.getElementById('usdtRadio');
    const usdtForm = document.getElementById('usdtForm');
    const squadcoSection = document.getElementById('squadcoSection');
    const squadcoBtn = document.getElementById('squadcoBtn');
    const usdtBtn = document.getElementById('usdtBtn');

    function selectPaymentMethod(method) {
        // Reset all
        squadcoMethod.classList.remove('active');
        usdtMethod.classList.remove('active');
        usdtForm.classList.add('hidden');
        squadcoSection.classList.add('hidden');
        
        if (method === 'squadco') {
            squadcoMethod.classList.add('active');
            squadcoRadio.checked = true;
            squadcoSection.classList.remove('hidden');
        } else if (method === 'usdt') {
            usdtMethod.classList.add('active');
            usdtRadio.checked = true;
            usdtForm.classList.remove('hidden');
        }
    }

    // Event listeners
    squadcoMethod.addEventListener('click', () => selectPaymentMethod('squadco'));
    usdtMethod.addEventListener('click', () => selectPaymentMethod('usdt'));
    
    squadcoMethod.addEventListener('click', (e) => {
        if (e.target !== squadcoRadio) {
            selectPaymentMethod('squadco');
        }
    });
    
    usdtMethod.addEventListener('click', (e) => {
        if (e.target !== usdtRadio) {
            selectPaymentMethod('usdt');
        }
    });

    // Auto-select first method
    selectPaymentMethod('squadco');
});

// Squadco Payment Initialization
function initializeSquadcoPayment() {
    const squadcoBtn = document.getElementById('squadcoBtn');
    const originalText = squadcoBtn.innerHTML;
    
    // Show loading state
    squadcoBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Loading...';
    squadcoBtn.disabled = true;
    
    // Generate transaction reference
    const reference = '<?php echo $squadco_reference; ?>';
    
    // Initialize Squadco widget
    const squadInstance = new squad({
        onClose: function() {
            console.log("Widget closed");
            squadcoBtn.innerHTML = originalText;
            squadcoBtn.disabled = false;
        },
        onLoad: function() {
            console.log("Widget loaded successfully");
        },
        onSuccess: function(response) {
            console.log("Payment successful", response);
            // Redirect to success page with reference
            const paymentType = '<?php echo $payment_type; ?>';
            const userId = '<?php echo $user_id; ?>';
            window.location.href = `payment-success.php?reference=${reference}&type=${paymentType}&user_id=${userId}&method=squadco`;
        },
        key: "<?php echo SQUADCO_PUBLIC_KEY; ?>",
        email: "<?php echo htmlspecialchars($user_email); ?>",
        amount: <?php echo $payment['amount']; ?>, // Already in kobo
        currency_code: "NGN",
        reference: reference,
        metadata: {
            user_id: "<?php echo $user_id; ?>",
            payment_type: "<?php echo $payment_type; ?>",
            product_name: "<?php echo $payment['name']; ?>"
        },
        callback_url: "<?php echo SITE_URL; ?>/payment-success.php?reference=" + reference + "&type=<?php echo $payment_type; ?>&user_id=<?php echo $user_id; ?>&method=squadco"
    });
    
    // Setup and open the widget
    try {
        squadInstance.setup();
        squadInstance.open();
    } catch (error) {
        console.error("Squadco initialization error:", error);
        alert("Error initializing payment. Please try again.");
        squadcoBtn.innerHTML = originalText;
        squadcoBtn.disabled = false;
    }
}

// Handle USDT form submission
document.getElementById('usdtForm').addEventListener('submit', function(e) {
    const usdtBtn = document.getElementById('usdtBtn');
    const originalText = usdtBtn.innerHTML;
    
    // Show loading state
    usdtBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
    usdtBtn.disabled = true;
    
    // Allow form to submit normally
});
</script>
</body>
</html>