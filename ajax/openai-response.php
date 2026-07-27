<?php
require_once __DIR__ . '/../bootstrap/app.php';

use App\Settings;

$siteSettings = Settings::load_settings('site');
$openaiSettings = Settings::load_settings('openai');


// check for valid page referer
$currentHost = $_SERVER['HTTP_HOST'];

$host = str_replace(["https://", "http://"], "", $siteSettings['httpServer']);
if (strtolower($host) != strtolower($currentHost)) {
    echo json_encode(['success' => false, 'msg' => __("cross_domain_error", "ERROR - Cross domain posting detected")]);
    exit;
}

// Read JSON input
$input = json_decode(file_get_contents('php://input'), true);

$userMessage = isset($input['message']) ? trim($input['message']) : '';
if (empty($userMessage)) {
    echo json_encode(['success' => false, 'msg' => __("empty_message_error", "ERROR - User message is empty")]);
    exit;
}
$systemMessage = isset($input['systemMessage']) ? trim($input['systemMessage']) : "You are a helpful assistant. Your job is to analyze the user's speech and provide appropriate responses based on the selected simulation. Do not add any kind of markup or HTML tags in your responses. It should be plain text only.";
// conversation history array
$freshSession = isset($input['freshSession']) && $input['freshSession'] == '1' ? true : false;
if (!isset($_SESSION['conversation_history']) || $freshSession) {
    $_SESSION['conversation_history'] = [
        ["role" => "system", "content" => $systemMessage]
    ];
}
$_SESSION['conversation_history'][] = ["role" => "user", "content" => $userMessage];
$postData = [
    "model" => "gpt-5-mini",
    "messages" => $_SESSION['conversation_history'],
];

if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') == 'xmlhttprequest') {

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $openaiSettings['apiKey']
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, '30'); //timeout in seconds
    // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    // curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        $return = ['success' => false, "msg" => 'CURL ERROR: ' . curl_error($ch)];
    } else {
        $result = json_decode($result, true);
        if (isset($result['error']) && !empty($result['error'])) {
            $return = ['success' => false, 'msg' => 'error: ' . json_encode($result['error'])];
        } else {
            $aiResponse = $result['choices'][0]['message']['content'];
            // let filter the response for newline, hypen etc
            $aiResponse = str_replace(["\n", "\r", "—"], "", $aiResponse);
            // append AI response to conversation history
            $_SESSION['conversation_history'][] = ["role" => "assistant", "content" => $aiResponse];
            $return = ['success' => true, 'response' => $aiResponse];
        }
    }
    curl_close($ch);
} else {
    $return = ['success' => false, 'msg' => 'invalid ajax request'];
}
echo json_encode($return);
exit;
