<?php
require_once 'config.php';

class USDTPayment {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Create a new USDT payment record
     */
    public function createPayment($user_id, $payment_type, $amount) {
        $reference = 'USDT_' . time() . '_' . rand(1000, 9999);
        
        $stmt = $this->pdo->prepare("
            INSERT INTO usdt_payments 
            (user_id, payment_type, amount, wallet_address, status) 
            VALUES (?, ?, ?, ?, 'pending')
        ");
        
        $stmt->execute([
            $user_id,
            $payment_type,
            $amount,
            USDT_WALLET_ADDRESS
        ]);
        
        $payment_id = $this->pdo->lastInsertId();
        
        return [
            'payment_id' => $payment_id,
            'reference' => $reference,
            'wallet_address' => USDT_WALLET_ADDRESS,
            'qr_code' => USDT_QR_CODE_PATH
        ];
    }

    /**
     * Update payment with transaction hash
     */
    public function updateWithTransactionHash($payment_id, $transaction_hash) {
        $stmt = $this->pdo->prepare("
            UPDATE usdt_payments 
            SET transaction_hash = ?, status = 'confirming', updated_at = NOW() 
            WHERE id = ? AND status = 'pending'
        ");
        
        return $stmt->execute([$transaction_hash, $payment_id]);
    }

    /**
     * Update payment confirmations
     */
    public function updateConfirmations($transaction_hash, $confirmations) {
        $stmt = $this->pdo->prepare("
            UPDATE usdt_payments 
            SET confirmations = ?, 
                status = CASE 
                    WHEN ? >= required_confirmations THEN 'completed' 
                    ELSE 'confirming' 
                END,
                updated_at = NOW() 
            WHERE transaction_hash = ? AND status IN ('confirming', 'pending')
        ");
        
        return $stmt->execute([$confirmations, $confirmations, $transaction_hash]);
    }

    /**
     * Get payment by ID
     */
    public function getPayment($payment_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM usdt_payments WHERE id = ?");
        $stmt->execute([$payment_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Check if payment is completed
     */
    public function isPaymentCompleted($payment_id) {
        $stmt = $this->pdo->prepare("
            SELECT status FROM usdt_payments 
            WHERE id = ? AND status = 'completed'
        ");
        $stmt->execute([$payment_id]);
        return $stmt->fetch() !== false;
    }

    /**
     * Log payment action
     */
    public function logAction($payment_id, $action, $data = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO usdt_payment_logs (payment_id, action, data) 
            VALUES (?, ?, ?)
        ");
        
        $stmt->execute([
            $payment_id,
            $action,
            $data ? json_encode($data) : null
        ]);
    }

    /**
     * Process completed USDT payment
     */
    public function processCompletedPayment($payment_id) {
        $payment = $this->getPayment($payment_id);
        
        if (!$payment || $payment['status'] !== 'completed') {
            return false;
        }

        // Process the payment similar to other payment methods
        $stmt = $this->pdo->prepare("
            INSERT INTO payments 
            (user_id, payment_type, amount, usdt_transaction_hash, status, metadata) 
            VALUES (?, ?, ?, ?, 'success', ?)
        ");
        
        $metadata = [
            'usdt_payment_id' => $payment_id,
            'confirmations' => $payment['confirmations'],
            'processed_at' => date('Y-m-d H:i:s')
        ];
        
        return $stmt->execute([
            $payment['user_id'],
            $payment['payment_type'],
            $payment['amount'],
            $payment['transaction_hash'],
            json_encode($metadata)
        ]);
    }
}