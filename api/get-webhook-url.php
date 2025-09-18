<?php
require_once '../settings.php';

header('Content-Type: application/json');

// Return the webhook URL if defined
if (defined('C_REST_WEB_HOOK_URL') && !empty(C_REST_WEB_HOOK_URL)) {
    echo json_encode([
        'success' => true,
        'webhook_url' => C_REST_WEB_HOOK_URL
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Webhook URL not configured'
    ]);
}
?>
