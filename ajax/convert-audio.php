<?php
require_once __DIR__ . '/../bootstrap/app.php';

use App\Settings;

$siteSettings = Settings::load_settings('site');
$storageSettings = Settings::load_settings('storage');

// check for valid page referer
$currentHost = $_SERVER['HTTP_HOST'];

$host = str_replace(["https://", "http://"], "", $siteSettings['httpServer']);
if (strtolower($host) != strtolower($currentHost)) {
    echo json_encode(['success' => false, 'msg' => __("cross_domain_error", "ERROR - Cross domain posting detected")]);
    exit;
}

try {

    if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        // capture exact error reason
        $phpFileUploadErrors = [
            0 => 'There is no error, the file uploaded with success',
            1 => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
            2 => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
            3 => 'The uploaded file was only partially uploaded',
            4 => 'No file was uploaded',
            6 => 'Missing a temporary folder',
            7 => 'Failed to write file to disk.',
            8 => 'A PHP extension stopped the file upload.',
        ];
        $errorMsg = isset($phpFileUploadErrors[$_FILES['video']['error']]) ? $phpFileUploadErrors[$_FILES['video']['error']] : 'Unknown upload error';
        throw new Exception('File upload error: ' . $errorMsg);
    }

    $freshSession = $_POST['freshSession'] == '1' ? true : false;
    if (!isset($_SESSION['longest_audio']) || $freshSession) {
        $_SESSION['longest_audio'] = [];
    }

    $outputDir = $uploadDir = $storageSettings['path'] . 'audio/';
    $maxDuration = 30;

    // generate unique filename
    $uniqueId = uniqid('recording_', true);
    $inputFile = $uploadDir . $uniqueId . '.webm';
    $outputFile = $outputDir . $uniqueId . '.wav';

    if (!move_uploaded_file($_FILES['video']['tmp_name'], $inputFile)) {
        throw new Exception('Failed to save uploaded file');
    }

    // build FFmpeg command
    $ffmpegCmd = sprintf(
        'ffmpeg -i %s -vn -acodec pcm_s16le -ar 16000 -ac 1 -t %d %s 2>&1',
        escapeshellarg($inputFile),
        $maxDuration,
        escapeshellarg($outputFile)
    );
    exec($ffmpegCmd, $output, $returnCode);

    if ($returnCode !== 0) {
        throw new Exception('FFmpeg conversion failed: ' . implode("\n", $output));
    }

    if (!file_exists($outputFile)) {
        throw new Exception('Output WAV file was not created');
    }

    unlink($inputFile);

    $fileSize = filesize($outputFile);
    $duration = getAudioDuration($outputFile);

    if ($duration !== null) {
        // store the longest audio duration in session
        if (!isset($_SESSION['longest_audio']['duration']) || $duration >= $_SESSION['longest_audio']['duration']) {
            $_SESSION['longest_audio'] = [
                'file' => $outputFile,
                'duration' => $duration,
                'matter' => $_POST['transcript']
            ];
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Audio converted successfully',
        'wavPath' => $outputFile,
        'fileSize' => $fileSize,
        'duration' => $duration,
        'longest_audio' => $_SESSION['longest_audio']
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Get audio duration using FFmpeg
 */
function getAudioDuration($filePath)
{
    $cmd = sprintf(
        'ffprobe -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 %s',
        escapeshellarg($filePath)
    );

    $duration = shell_exec($cmd);
    return $duration ? (float)trim($duration) : null;
}
