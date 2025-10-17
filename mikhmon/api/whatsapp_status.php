<?php
header('Content-Type: application/json');
require_once '../api/whatsapp.php';

$response = ['success' => false];

try {
    $status = isWhatsAppReady();
    $response = [
        'success' => true,
        'whatsapp_ready' => $status
    ];
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
?>