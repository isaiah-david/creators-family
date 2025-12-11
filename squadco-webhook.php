<?php
require_once 'includes/config.php';
require_once 'includes/squadco-functions.php';

// Get the raw POST data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    die('Invalid data');
}

// Verify the webhook signature (Squadco sends this)
// You should verify the signature in production
$secret_key = SQUADCO_SECRET_KEY;

// Log the webhook data
file_put_contents('squadco-webhook.log', date('Y-m-d H:i:s') . ' - ' . print_r($data, true) . "\n", FILE_APPEND);

// Process the webhook
if (isset($data['event']) && $data['event'] === 'charge.success') {
    $transaction = $data['data'];
    
    if ($transaction['status'] === 'success') {
        // Update your database
        $reference = $transaction['reference'];
        
        // Here you would update your payments table
        // and activate the user's account
        // Similar to the verification logic in payment-success.php
        
        http_response_code(200);
        echo 'Webhook processed successfully';
    }
} else {
    http_response_code(200);
    echo 'Event not processed';
}