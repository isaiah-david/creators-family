<?php
require_once 'config.php';

class SquadcoPayment {
    private $secretKey;
    private $baseUrl;

    public function __construct() {
        $this->secretKey = SQUADCO_SECRET_KEY;
        $this->baseUrl = SQUADCO_BASE_URL;
    }

    /**
     * Verify a payment using transaction reference
     */
    public function verifyPayment($reference) {
        $curl = curl_init();
        
        curl_setopt_array($curl, [
            CURLOPT_URL => $this->baseUrl . '/transaction/verify/' . $reference,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . $this->secretKey,
                "Cache-Control: no-cache"
            ],
        ]);
        
        $response = curl_exec($curl);
        $error = curl_error($curl);
        curl_close($curl);
        
        if ($error) {
            return ['success' => false, 'error' => $error];
        }
        
        $result = json_decode($response, true);
        
        // Debug logging
        if (DEBUG_MODE) {
            error_log("Squadco Verify Response: " . print_r($result, true));
        }
        
        // Check response structure based on Squadco documentation
        if (isset($result['status']) && $result['status'] === true) {
            if (isset($result['data']['status']) && $result['data']['status'] === 'success') {
                return [
                    'success' => true,
                    'data' => $result['data']
                ];
            }
        }
        
        // Alternative response structure
        if (isset($result['success']) && $result['success'] === true) {
            if (isset($result['data']['transaction_status']) && $result['data']['transaction_status'] === 'success') {
                return [
                    'success' => true,
                    'data' => $result['data']
                ];
            }
        }
        
        $errorMessage = 'Payment verification failed';
        if (isset($result['message'])) {
            $errorMessage = $result['message'];
        }
        
        return ['success' => false, 'error' => $errorMessage];
    }

    /**
     * Generate unique reference for transaction
     */
    public static function generateReference() {
        return 'SQD_' . time() . '_' . rand(1000, 9999);
    }
}