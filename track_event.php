<?php
require_once 'vendor/autoload.php';

include './HubspotService.php';

header('Content-Type: application/json');

try {
    // Get the raw POST data
    $rawData = file_get_contents('php://input');
    $data = json_decode($rawData, true);

    if (!$data || !isset($data['eventName']) || !isset($data['properties'])) {
        throw new Exception('Invalid request data');
    }

    $hubspot = new HubspotService();

    // Track the event
    $hubspot->recordCouponDeal(['id' => 3,'email' => 'ish@js.com'],'ereeer');

    echo json_encode([
        'timestamp' => date('c'),
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('c')
    ]);
}