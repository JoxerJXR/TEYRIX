<?php
declare(strict_types=1);

/**
 * TEYRIX API — health check
 * GET /api/v1/health.php
 * This endpoint confirms that PHP is available on the hosting account.
 * Do not expose configuration, credentials, server paths or environment data here.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

http_response_code(200);
echo json_encode([
    'success' => true,
    'service' => 'TEYRIX API',
    'version' => '1.0.0',
    'status' => 'online',
    'timestamp' => gmdate('c')
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
