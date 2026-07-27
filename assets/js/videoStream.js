// request video and audio stream from user
const getUserVideoStream = async () => {
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
        videoElement.srcObject = stream;
    } catch (error) {
        console.error("Error accessing user media:", error);
    }
};

const initializeSpeechRecognition = () => {
    // check if mediaRecorder is available
    if (!mediaRecorder) {
        console.error("MediaRecorder is not initialized. Cannot start speech recognition.");
        return null;
    }
    // Check for browser support
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

    if (!SpeechRecognition) {
        console.warn("Speech Recognition API is not supported in this browser");
        return null;
    }

    const recognition = new SpeechRecognition();
    recognition.continuous = true;
    recognition.interimResults = false;
    recognition.lang = "en-US";

    recognition.onresult = (event) => {
        for (let i = event.resultIndex; i < event.results.length; i++) {
            if (event.results[i].isFinal) {
                const transcript = event.results[i][0].transcript;
                const timestamp = Date.now();

                transcripts.push({
                    timestamp: timestamp,
                    text: transcript.trim(),
                    isFinal: true,
                });

                console.log("Transcript captured:", transcript);
            }
        }
    };

    recognition.onerror = (event) => {
        console.error("Speech recognition error:", event.error);

        // Auto-restart on certain errors
        if (event.error === "no-speech" || event.error === "audio-capture") {
            console.log("Attempting to restart speech recognition...");
            setTimeout(() => {
                if (speechRecognition && mediaRecorder && mediaRecorder.state === "recording") {
                    try {
                        speechRecognition.start();
                    } catch (e) {
                        console.error("Failed to restart speech recognition:", e);
                    }
                }
            }, 1000);
        }
    };

    recognition.onend = () => {
        console.log("Speech recognition ended");
        console.log("Total transcripts captured:", transcripts.length);

        // Only restart if we're still recording
        if (isRecording) {
            console.log("Restarting speech recognition...");
            try {
                recognition.start();
            } catch (e) {
                console.error("Failed to restart speech recognition:", e);
            }
        } else {
            // Recording has stopped, process the transcripts
            console.log("Transcripts available for processing:", transcripts);
            processTranscripts();
        }
    };

    return recognition;
};

const processTranscripts = async () => {
    if (transcripts.length === 0) {
        console.log("No transcripts to process");
        return;
    }

    let latestTranscriptText = transcripts[transcripts.length - 1].text;
    console.log("Latest transcript text:", latestTranscriptText);

    // let aiResponse = await chatCompletionWithOpenAI(latestTranscriptText, freshSession, systemMessage);
    // freshSession = false;
    // await sendMessage(aiResponse, "repeat");

    //use callback instead of await
    chatWithOpenAI(latestTranscriptText, freshSession, systemMessage, async (aiResponse) => {
        if (aiResponse) {
            freshSession = false;
            // Set user response for current transcript
            if (transcriptObj) {
                transcriptObj.user = latestTranscriptText;
            }
            await sendMessage(aiResponse, "repeat");
        }
    });

    const recordedBlob = new Blob(recordedChunks, { type: mediaRecorderOptions.mimeType });
    await uploadRecording(recordedBlob, latestTranscriptText, freshSession);
};

const uploadRecording = async (recordedBlob, currentTranscript, isFreshSession) => {
    const formData = new FormData();
    formData.append("video", recordedBlob, "recording.webm");
    formData.append("transcript", currentTranscript);
    formData.append("freshSession", isFreshSession ? 1 : 0);

    try {
        const response = await fetch("ajax/convert-audio.php", {
            method: "POST",
            headers: {
                "X-Requested-With": "XMLHttpRequest",
            },
            body: formData,
        });

        if (!response.ok) {
            throw new Error("Upload failed");
        }

        const result = await response.json();
        console.log("Conversion result:", result);

        if (result.success && result.wavUrl) {
            //window.open(result.wavUrl, "_blank");
            //console.log("Auio Result:", result);
        }

        return result;
    } catch (error) {
        console.error("Error uploading:", error);
        throw error;
    }
};

const captureSnapshot = async () => {
    if (!stream) {
        console.error("No media stream available for snapshot");
        return;
    }
    const videoTrack = stream.getVideoTracks()[0];
    const imageCapture = new ImageCapture(videoTrack);
    try {
        const bitmap = await imageCapture.grabFrame();
        const canvas = document.createElement("canvas");
        canvas.width = bitmap.width;
        canvas.height = bitmap.height;
        const context = canvas.getContext("2d");
        context.drawImage(bitmap, 0, 0);

        // Convert to blob with high quality JPEG
        // const blob = await new Promise((resolve) => {
        //     canvas.toBlob(resolve, "image/jpeg", 0.95);
        // });
        // console.log("Snapshot captured via grabFrame:", blob.size, "bytes");
        // return blob;

        const dataUrl = canvas.toDataURL("image/jpeg", 0.5);
        //console.log("Snapshot captured:", dataUrl);
        return dataUrl;
    } catch (error) {
        console.error("Error capturing snapshot:", error);
    }
};

const startRecording = async () => {
    if (!stream) {
        console.error("No media stream available for recording");
        return;
    }
    try {
        if (!MediaRecorder.isTypeSupported(mediaRecorderOptions.mimeType)) {
            console.warn(`${mediaRecorderOptions.mimeType} is not supported on this browser.`);
            mediaRecorderOptions = { mimeType: "video/webm" };

            if (!MediaRecorder.isTypeSupported(mediaRecorderOptions.mimeType)) {
                console.warn(`Generic ${mediaRecorderOptions.mimeType} is also not supported. Recording might fail.`);
            }
        }
        recordedChunks = [];
        snapshots = [];
        transcripts = [];
        isRecording = true;
        mediaRecorder = new MediaRecorder(stream, mediaRecorderOptions);

        mediaRecorder.ondataavailable = (event) => {
            if (event.data.size > 0) {
                recordedChunks.push(event.data);
            }
        };

        mediaRecorder.onstop = () => {
            saveRecording();
        };

        mediaRecorder.start();

        // initialize and start speech recognition
        speechRecognition = initializeSpeechRecognition();
        if (speechRecognition) {
            try {
                speechRecognition.start();
                console.log("Speech recognition started");
            } catch (error) {
                console.error("Error starting speech recognition:", error);
            }
        }

        // capture snapshot every 2 seconds
        snapshotInterval = setInterval(async () => {
            const snapshotDataUrl = await captureSnapshot();
            if (snapshotDataUrl) {
                snapshots.push(snapshotDataUrl);
                await analyzeImaegeWithOpenAI(snapshotDataUrl, openAISocketInstance);
            }
        }, 2000);

        startButton.disabled = true;
        stopButton.disabled = false;
        stopButton.classList.remove("d-none");
        startButton.classList.add("d-none");
        recordingConrols.classList.remove("d-none");
    } catch (error) {
        console.error("Error starting recording:", error);
    }
};

const stopRecording = async () => {
    isRecording = false;
    if (speechRecognition) {
        speechRecognition.stop();
        console.log("Speech recognition stopped");
    }

    if (snapshotInterval) {
        clearInterval(snapshotInterval);
        snapshotInterval = null;
    }
    if (mediaRecorder && mediaRecorder.state !== "inactive") {
        mediaRecorder.stop();
    }
};

const saveRecording = async () => {
    //const recordedBlob = new Blob(recordedChunks, { type: mediaRecorderOptions.mimeType });
    // You can now use the recordedBlob for uploading or playback
    //console.log("Recording stopped. Recorded blob size:", recordedBlob.size);

    //startButton.disabled = false;
    stopButton.disabled = true;
    //startButton.classList.remove("d-none");
    stopButton.classList.add("d-none");
    recordingConrols.classList.add("d-none");
};

const closeStreamSession = async () => {
    // stop all media tracks
    if (stream) {
        stream.getTracks().forEach((track) => track.stop());
        stream = null;
    }
    if (mediaRecorder && mediaRecorder.state !== "inactive") {
        mediaRecorder.stop();
    }
    if (speechRecognition) {
        speechRecognition.stop();
    }
    if (snapshotInterval) {
        clearInterval(snapshotInterval);
        snapshotInterval = null;
    }
};

let videoElement;
let mediaRecorder;
let recordedChunks = [];
let snapshots = [];
let transcripts = [];
let snapshotInterval = null;
let stream;
let speechRecognition = null;
let isRecording = false;
// MediaRecorder options for audio and video recording
let mediaRecorderOptions = { mimeType: "video/webm;codecs=opus" };

let startButton;
let stopButton;
let freshSession = true;
let recordingConrols;

// run when dom is loaded
window.addEventListener("load", async () => {
    videoElement = document.getElementById("userVideo");
    startButton = document.getElementById("startButton");
    stopButton = document.getElementById("stopButton");
    recordingConrols = document.getElementById("recordingControls");
    if (!videoElement) {
        console.error("User video element not found");
        return;
    }

    await getUserVideoStream();

    startButton.addEventListener("click", async () => {
        await startRecording();
    });

    stopButton.addEventListener("click", async () => {
        await stopRecording();
    });
});

window.addEventListener("beforeunload", async () => {
    await closeStreamSession();
});
