<?php
require_once __DIR__ . '/../bootstrap/app.php';

use App\Settings;

$siteSettings = Settings::load_settings('site');
$heygenSettings = Settings::load_settings('heygen');


// check for valid page referer
$currentHost = $_SERVER['HTTP_HOST'];

$host = str_replace(["https://", "http://"], "", $siteSettings['httpServer']);
if (strtolower($host) != strtolower($currentHost)) {
    echo json_encode(['success' => false, 'msg' => __("cross_domain_error", "ERROR - Cross domain posting detected")]);
    exit;
}

if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') == 'xmlhttprequest') {
    // get temporary session token from heygen
    $ch = curl_init('https://api.heygen.com/v1/streaming.create_token');
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'X-Api-Key: ' . $heygenSettings['apiKey']]);
    curl_setopt($ch, CURLOPT_TIMEOUT, '20'); //timeout in seconds
    // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    // curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        $return = ['success' => false, "msg" => 'CURL ERROR: ' . curl_error($ch)];
    } else {
        $result = json_decode($result, true);
        if (isset($result['error']) && !empty($result['error'])) {
            $return = ['success' => false, 'msg' => 'error from heygen: ' . json_encode($result['error'])];
        } else {
            $tokenData = $result['data'];
            $return = ['success' => true, 'token' => $tokenData['token']];
        }
    }
    curl_close($ch);
} else {
    $return = ['success' => false, 'msg' => 'invalid ajax request'];
}
echo json_encode($return);
exit;
