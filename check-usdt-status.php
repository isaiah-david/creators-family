<?php
require_once 'includes/config.php';
require_once 'includes/usdt-functions.php';

header('Content-Type: application/json');

if (!isset($_GET['payment_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Payment ID required']);
    exit();
}

$payment_id = $_GET['payment_id'];
$usdt_payment = new USDTPayment($pdo);

// Get payment status
$payment = $usdt_payment->getPayment($payment_id);

if (!$payment) {
    echo json_encode(['status' => 'error', 'message' => 'Payment not found']);
    exit();
}

// In a real implementation, you would check blockchain here
// For now, return current status
echo json_encode([
    'status' => $payment['status'],
    'confirmations' => $payment['confirmations'],
    'required_confirmations' => USDT_CONFIRMATION_THRESHOLD,
    'completed' => $payment['status'] === 'completed'
]);