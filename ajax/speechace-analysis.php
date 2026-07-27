<?php
require_once __DIR__ . '/../bootstrap/app.php';

use App\Settings;

$siteSettings = Settings::load_settings('site');
$speechaceSettings = Settings::load_settings('speechace');

// check for valid page referer
$currentHost = $_SERVER['HTTP_HOST'];

$host = str_replace(["https://", "http://"], "", $siteSettings['httpServer']);
if (strtolower($host) != strtolower($currentHost)) {
    echo json_encode(['success' => false, 'msg' => __("cross_domain_error", "ERROR - Cross domain posting detected")]);
    exit;
}

try {
    if (empty($_SESSION['longest_audio'])) {
        throw new Exception('No audio file found in session.');
    }

    //send data for language analysis
    $curl = curl_init();
    $matter = $_SESSION['longest_audio']['matter'];
    $path = $_SESSION['longest_audio']['file'];

    curl_setopt_array($curl, array(
        CURLOPT_URL => "https://api.speechace.co/api/scoring/text/v0.2/json?key=" . $speechaceSettings["apiKey"] . "&dialect=en-us&user_id=XYZ-ABC-99001",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => array(
            'text' => $matter,
            'user_audio_file' => curl_file_create($path, "audio/wav", "wavefile"),
            'question_info' => '\'u1/q1\''
        ),
    ));

    $response = curl_exec($curl);
    $err = curl_error($curl);

    curl_close($curl);

    if ($err) {
        throw new Exception('Error during cURL request: ' . $err);
    }
    $response_mapping = json_decode($response, true);
    if ($response_mapping['status'] == 'error') {
        $htmlMsg = "";
        if (isset($response_mapping['short_message'])) {
            $htmlMsg .= "Speechace API Error Short message: " . htmlspecialchars($response_mapping['short_message']) . "\n";
        }
        if (isset($response_mapping['detail_message'])) {
            $htmlMsg .= "Speechace API Error detail message: " . htmlspecialchars($response_mapping['detail_message']) . "\n";
        }
        throw new Exception($htmlMsg);
    }
    $result = $response_mapping;
    $wordScore = $result['text_score']['word_score_list'];
    $pronunciationScore = $result['text_score']['quality_score'];
    //find the two words with the lowest scores by sorting them as per score
    $arrWords = [];
    foreach ($wordScore as $ws) {
        //$phoneList=$ws['phone_score_list'];
        $arrWords[] = $ws;
    }

    $sorted = false;
    while (!$sorted) {
        $sorted = true;
        for ($i = 0; $i < count($arrWords) - 1; $i++) {
            $first = $arrWords[$i];
            $second = $arrWords[$i + 1];
            if (intval($first["quality_score"]) > intval($second["quality_score"])) {
                $sorted = false;
                $arrWords[$i] = $second;
                $arrWords[$i + 1] = $first;
            }
        }
    }
    $lowest1 = $arrWords[0];
    $lowest2 = $arrWords[1];

    $outputHtml = "";
    $outputHtml .= '<h4 class="fs-6 mb-2">Overall Pronunciation quality score: ' . $pronunciationScore . '%</h4>';

    foreach ($wordScore as $ws) {
        // check if this word is among the lowest scorers
        $isLow = false;
        if ($ws["word"] == $lowest1["word"] && $ws["quality_score"] == $lowest1["quality_score"])
            $isLow = true;
        if ($ws["word"] == $lowest2["word"] && $ws["quality_score"] == $lowest2["quality_score"])
            $isLow = true;

        $phoneList = $ws['phone_score_list'];
        $outputHtml .= '<div class="mb-3 p-2 border rounded ' . ($isLow ? 'bg-warning bg-opacity-25' : '') . '">';
        $outputHtml .= '<h5 class="fs-6 mb-2">' . htmlspecialchars($ws['word']) . ' (' . $ws['quality_score'] . '%)</h5>';
        $outputHtml .= '<div class="ms-3 small"><strong>Phoneme Scores:</strong><br>';
        foreach ($phoneList as $phone) {
            $outputHtml .= '<div>' . htmlspecialchars($phone['phone']) . ' - ' . number_format($phone['quality_score'], 2) . '%</div>';
        }
        $outputHtml .= '</div></div>';
    }
    echo json_encode(['success' => true, 'html' => $outputHtml]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'msg' => $e->getMessage()]);
}
