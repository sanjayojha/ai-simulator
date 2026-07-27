<?php
require_once __DIR__ . '/bootstrap/app.php';

$_SESSION['longest_audio'] = []; // used in ajax
$_SESSION['conversation_history'] = []; // used in ajax
use App\Settings;

$simulationArr = [
    1 => 'Sales Simulation — practice selling a product',
    2 => 'Social Conversation — have a friendly chat.'
];
$welcomeMessageArr = [
    1 => 'Hi there! What product are you trying to sell me today?',
    2 => 'Hey! Nice to meet you, how is your day going?'
];
$systemMessageArr = [
    1 => 'You are a customer interested in buying a product. Engage in a friendly and persuasive conversation with the user who is trying to sell you the product. Ask questions about the product features, benefits, and pricing. Show interest and enthusiasm throughout the conversation. But keep the response short.',
    2 => 'You are a friendly individual looking to have a casual conversation. Engage in light-hearted topics such as hobbies, interests, recent events, or general life experiences. Keep the tone positive and upbeat, and encourage the user to share more about themselves. Keep the response short.'
];
$selectedSimulation = isset($_GET['simulation']) && array_key_exists($_GET['simulation'], $simulationArr) ? $_GET['simulation'] : 2; // Default to 2
$simulationName = $simulationArr[$selectedSimulation];

$welcomeMessage = $welcomeMessageArr[$selectedSimulation];

$systemMessage = $systemMessageArr[$selectedSimulation];

$userName = isset($_GET['userName']) ? trim($_GET['userName']) : 'Guest';

$avatarIds = [
    'avatar1' => 'Katya_Chair_Sitting_public',
    'avatar2' => 'Pedro_Chair_Sitting_public'
];

$selectedAvatar = isset($_GET['selectedAvatar']) && in_array($_GET['selectedAvatar'], ['avatar1', 'avatar2']) ? $_GET['selectedAvatar'] : 'avatar1';

$siteSettings = Settings::load_settings('site');
$pageTitle = 'Start Simulation';
include_once "layouts/head.php";
?>

<body>
    <?php include_once 'layouts/page-header.php'; ?>
    <div class="container mt-4">
        <div class="row flex-column justify-content-center align-items-center p-2">
            <div class="d-flex justify-content-between">
                <div class="metaInfo">
                    <div class="simulation"><strong>Simulation:</strong> <?= htmlspecialchars($simulationName) ?></div>
                    <div><strong>Language:</strong> English</div>
                </div>
                <div class="timeInfo">
                    <div><strong>Total Duration:</strong> 3 minutes</div>
                    <div><strong>Time Left:</strong> <span id="countdownTimer"></span></div>
                    <div><button id="endSession" class="btn btn-dark screen2">END SESSION</button></div>
                </div>
            </div>
            <div class="mt-5 text-center screen2">
                <div>
                    Your 3-minute conversation starts now!<br>
                    Remember to smile — the system will track it in real time.
                </div>
                <div class="mt-2 flashingText text-danger d-none" id="flashingWarning">
                    Recording is going to end soon!
                </div>
            </div>

            <div class="mt-5 text-center screen3 d-none" id="analyzingMessage">
                Time's up!<br>
                Analyzing your performance... please wait.
            </div>

            <div class="interactionArea d-flex mt-4 gap-4 screen2">
                <div class="heygenAvatar mx-auto bg-white ratio ratio-16x9">
                    <video id="mediaElement" class="border p-1" autoplay></video>
                    <canvas id="avatarCanvas" class="border p-1"></canvas>
                    <div id="status" class="p-2.5 bg-gray-50 border border-gray-300 rounded-md h-[100px] overflow-y-auto font-mono text-sm" style="display: none;"></div>
                </div>

                <div class="mx-auto bg-white">
                    <div class="userVideoStream ratio ratio-16x9">
                        <video id="userVideo" class="border p-1" autoplay muted></video>
                    </div>
                    <div class="userControls mt-2 text-center">
                        <div class="d-none" id="recordingIntimer"></div>
                        <button id="startButton" class="btn btn-secondary btn-sm d-none" title="Start Playback">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-play-fill" viewBox="0 0 16 16">
                                <path d="m11.596 8.697-6.363 3.692c-.54.313-1.233-.066-1.233-.697V4.308c0-.63.692-1.01 1.233-.696l6.363 3.692a.802.802 0 0 1 0 1.393" />
                            </svg> RECORD
                        </button>
                        <div id="recordingControls" class="text-center d-none">
                            <button id="stopButton" class="btn btn-secondary btn-sm d-none" title="Stop Playback">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-stop-circle-fill" viewBox="0 0 16 16">
                                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M6.5 5A1.5 1.5 0 0 0 5 6.5v3A1.5 1.5 0 0 0 6.5 11h3A1.5 1.5 0 0 0 11 9.5v-3A1.5 1.5 0 0 0 9.5 5z" />
                                </svg> STOP
                            </button><br>
                            <span class="mt-2 small">Click STOP to stop recording</span>
                        </div>
                    </div>
                    <!-- Realtime progress bar for smile analysis -->
                    <div id="smileProgressContainer" class="text-center mt-3">
                        <div class="progress m-auto" style="height: 20px; width: 325px;">
                            <div id="smileProgressBar" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div id="progressBarText" class="progress-bar-text"></div>
                    </div>
                </div>
            </div> <!-- end of screen2 -->

            <div class="analysisResults mt-2 screen3 d-none">

                <div id="analysisProgress" class="progress m-auto" style="height: 20px; width: 425px;">
                    <div id="analysisProgressBar" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                </div>

                <div class="individualResultBoxes d-flex gap-3 mt-5 justify-content-between flex-wrap">
                    <div id="engPronunciation" class="analysisBox border p-3" style="width: 30%; height: 250px;">
                        <h3 class="mb-2 fs-5">English Fluency</h3>
                        <div id="pronunciationContent"></div>
                    </div>
                    <div id="dialogueQuality" class="analysisBox border p-3" style="width: 30%; height: 250px;">
                        <h3 class="mb-2 fs-5">Dialogue Fluency</h3>
                        <div id="dialogueContent"></div>
                    </div>
                    <div id="smileSummary" class="analysisBox border p-3" style="width: 30%; height: 250px;">
                        <h3 class="mb-2 fs-5">Smile Summary</h3>
                        <div id="smileContent"></div>
                    </div>
                </div>

                <div class="finalResultBox analysisBox mt-5 border p-3" style="height: 250px;">
                    <h3 class="mb-2 fs-5">Final Result</h3>
                    <div id="finalSummaryContent"></div>
                </div>

            </div> <!-- end of screen3 -->

        </div>

        <div id="loadingOverlay" style="display:none;" class="position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center bg-black text-white bg-opacity-75">
            <div class="text-center">
                <div class="spinner-border text-primary mb-2" role="status">
                    <span class="visually-hidden"><?= __('loading', 'Loading...') ?></span>
                </div>
                <div><?= __('processing', 'Loading...') ?></div>
            </div>
        </div>

        <script>
            const webRoot = "<?= $siteSettings['httpServer'] . $siteSettings['webRoot'] ?>";
            const heygenAvatarId = "<?= $avatarIds[$selectedAvatar] ?>";
            const welcomeMessage = "<?= htmlspecialchars($welcomeMessage, ENT_QUOTES) ?>";
            const systemMessage = "<?= htmlspecialchars($systemMessage, ENT_QUOTES) ?>";
            const activeSimulation = <?= (int)$selectedSimulation ?>;
            // variables to save session info for analysis later
            let transcriptTextArr = [];
            let transcriptObj = {};
            let smileDataArr = [];
            let recordingBlob = null;
            let progressBar = 0;
        </script>
        <script src="<?= $siteSettings['httpServer'] . $siteSettings['webRoot'] ?>assets/js/app.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/livekit-client@2.11.3/dist/livekit-client.umd.min.js"></script>
        <script src="<?= $siteSettings['httpServer'] . $siteSettings['webRoot'] ?>assets/js/heygen.js"></script>
        <script src="<?= $siteSettings['httpServer'] . $siteSettings['webRoot'] ?>assets/js/videoStream.js"></script>
        <script src="<?= $siteSettings['httpServer'] . $siteSettings['webRoot'] ?>assets/js/openAI.js"></script>
        <script src="<?= $siteSettings['httpServer'] . $siteSettings['webRoot'] ?>assets/js/speechace.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Countdown Timer
                const countdownTimer = document.getElementById('countdownTimer');
                let timeLeft = 180; // 3 minutes in seconds

                const updateTimer = () => {
                    const minutes = Math.floor(timeLeft / 60);
                    const seconds = timeLeft % 60;
                    countdownTimer.textContent = `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;
                    if (timeLeft > 0) {
                        timeLeft--;
                        if (timeLeft === 9) {
                            document.getElementById('flashingWarning').classList.remove('d-none');
                        }
                    } else {
                        onCloseSession();
                    }
                };

                updateTimer();
                const timerInterval = setInterval(updateTimer, 1000);



                document.getElementById('endSession').addEventListener('click', async () => {
                    onCloseSession();
                });

                const onCloseSession = async () => {
                    setProgressBar(10);
                    clearInterval(timerInterval);
                    document.querySelectorAll('.screen2').forEach(el => el.classList.add('d-none'));
                    document.querySelectorAll('.screen3').forEach(el => el.classList.remove('d-none'));
                    await closeAllSessions();

                    setProgressBar(20);

                    // console.log("TranscriptArr: ", transcriptTextArr)
                    // let printText = "";
                    // transcriptTextArr.forEach(item => {
                    //     printText += `Assistant: ${item.assistant}\n`;
                    //     printText += `User: ${item.user}\n\n`;
                    // });
                    // console.log("Full Transcript: \n", printText);
                    await updateSmileAnalysisResults();
                    setProgressBar(25);
                    await updateFinalResults();
                    setProgressBar(60);
                    await updatePronunciationAnalysisResults();
                    setProgressBar(80);
                    await updateDialogueQualityResults();
                    setProgressBar(100);

                };
                const closeAllSessions = async () => {
                    await closeHeygenSession();
                    await closeStreamSession();
                    await closeOpenAISession();
                };

                const updateSmileAnalysisResults = async () => {
                    let totalSmile = 0;
                    smileDataArr.forEach(rating => {
                        totalSmile += rating;
                    });
                    let avgSmile = (smileDataArr.length > 0) ? (totalSmile / smileDataArr.length) : 0;
                    avgSmile = avgSmile.toFixed(2);
                    //remove .00 if any
                    avgSmile = parseFloat(avgSmile);


                    let feedbackText = "";
                    if (avgSmile > 60) {
                        feedbackText = "Great job! You maintained a positive and engaging demeanor throughout the conversation.";
                    } else if (avgSmile > 30) {
                        feedbackText = "Good effort! However, try to smile more often to create a friendlier atmosphere.";
                    } else {
                        feedbackText = "You might want to work on your facial expressions. Smiling more can help improve the interaction.";
                    }
                    document.getElementById('smileContent').innerHTML = `
                        <p>${feedbackText}</p>
                        <p>Your average smile rating during the conversation was: <strong>${avgSmile}%</strong></p>
                    `;

                }

                const updateFinalResults = async () => {
                    let printText = "";
                    transcriptTextArr.forEach(item => {
                        printText += `Assistant: ${item.assistant}\n`;
                        printText += `User: ${item.user}\n\n`;
                    });
                    const analysisObj = await finalAnalysis(printText, activeSimulation);
                    if (!analysisObj) {
                        document.getElementById('finalSummaryContent').innerHTML = '';
                        return;
                    }
                    document.getElementById('finalSummaryContent').innerHTML = `
                        <p><strong>Dialogue Quality Score:</strong> ${analysisObj.score} / 5</p>
                        <p><strong>Summary of Improvements:</strong> ${analysisObj.summary}</p>
                    `;
                }

                const updatePronunciationAnalysisResults = async () => {

                    const analysisHtml = await pronunciationAnalysis();
                    if (!analysisHtml) {
                        document.getElementById('pronunciationContent').innerHTML = '';
                        return;
                    }
                    document.getElementById('pronunciationContent').innerHTML = analysisHtml;

                }
                const updateDialogueQualityResults = async () => {
                    let printText = "";
                    transcriptTextArr.forEach(item => {
                        printText += `Assistant: ${item.assistant}\n`;
                        printText += `User: ${item.user}\n\n`;
                    });
                    const analysisObj = await dialogueQualityAnalysis(printText);
                    if (!analysisObj) {
                        document.getElementById('dialogueContent').innerHTML = '';
                        return;
                    }
                    document.getElementById('dialogueContent').innerHTML = `
                    <p><strong>Your Fluency Score:</strong> ${analysisObj.score} / 5</p>`;

                }

            });
        </script>
</body>

</html>