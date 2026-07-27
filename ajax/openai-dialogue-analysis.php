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

$transcript = isset($input['transcript']) ? trim($input['transcript']) : '';
if (empty($transcript)) {
    echo json_encode(['success' => false, 'msg' => __("empty_message_error", "Transcript cannot be empty")]);
    exit;
}


$systemMessage = "You are a helpful assistant, your job is to analyze the transcript.";

$userPrompt = '
=======Start of Transcript=======
 {{transcript}}
=======End of transcript========

Rate the above transcript for english fluency on a scale of 1 to 5 with 1 being the lowest and 5 being the highest. 

Very Important: Only analyze the user\'s part of the conversation. But use the entire transcript for context.

The response must be in JSON in the following format:

{
    "score": 1-5
} 
';

$userPrompt = str_replace("{{transcript}}", $transcript, $userPrompt);


$inputData = [
    ["role" => "system", "content" => $systemMessage],
    ["role" => "user", "content" => $userPrompt]
];
$postData = [
    "model" => "gpt-5-mini",
    "messages" => $inputData,
    "response_format" => ["type" => "json_object"]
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
            $aiResponse = trim($aiResponse);
            $aiResponse = json_decode($aiResponse, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $return = ['success' => false, 'msg' => 'Invalid JSON response from AI'];
            } else {
                if (!isset($aiResponse['score'])) {
                    $return = ['success' => false, 'msg' => 'Incomplete response from AI', 'airesponse' => $aiResponse];
                } else {
                    $score = (int)$aiResponse['score'];
                    $return = ['success' => true, 'response' => ['score' => $score]];
                }
            }
        }
    }
    curl_close($ch);
} else {
    $return = ['success' => false, 'msg' => 'invalid ajax request'];
}
echo json_encode($return);
exit;
