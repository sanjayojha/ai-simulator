/**
 * Fetches the temporary Heygen session token from the server
 */
const getSessionToken = async () => {
    try {
        // webRoot is defined in the php file
        const response = await fetch(webRoot + "ajax/heygen-session-token.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        });
        if (!response.ok) {
            throw new Error("Network response was not ok");
        }
        const data = await response.json();
        if (data.success) {
            return data.token;
        } else {
            throw new Error("Failed to get session token");
        }
    } catch (error) {
        console.error("Error fetching session token:", error);
        return null;
    }
};

// Not in use. Its needed only if we want STT for the audio input from microphone
const connectWebSocket = async (endPointUrl, token, sessionInfo, lang = "en") => {
    try {
        const params = new URLSearchParams({
            session_id: sessionInfo.session_id,
            session_token: token,
            silence_response: false,
            opening_text: "",
            stt_language: lang,
        });
        const wsUrl = `wss://${new URL(endPointUrl).host}/v1/ws/streaming.chat?${params}`;
        const ws = new WebSocket(wsUrl);

        ws.onopen = () => {
            console.log("Heygen WebSocket connection opened");
        };

        ws.onmessage = (event) => {
            const eventData = JSON.parse(event.data);
            console.log("Raw WebSocket event:", eventData);

            // Detect various task events to determine avatar speaking status
            const speakingEvents = ["TaskStart", "AvatarSpeechStart"];
            const finishedEvents = ["TaskEnd", "AvatarSpeechEnd"];

            if (speakingEvents.includes(eventData.type) || (eventData.type === "TaskProgress" && eventData.data?.task_type === "talk")) {
                console.log("Avatar started speaking");
                isAvatarSpeaking = true;
            }

            if (finishedEvents.includes(eventData.type) || (eventData.type === "SpeechToText" && eventData.data?.status === "done")) {
                console.log("Avatar finished speaking: ", eventData.type);
                isAvatarSpeaking = false;
            }

            // Handle streaming status
            if (eventData.type === "StreamingStatus" && eventData.data) {
                isAvatarSpeaking = eventData.data.status === "SPEAKING";
            }
        };

        ws.onerror = (error) => {
            console.error("HeyGen WebSocket error:", error);
        };

        ws.onclose = () => {
            console.log("HeyGen WebSocket connection closed");
        };

        return ws;
    } catch (error) {
        console.error("Error connecting to Heygen WebSocket:", error);
        return null;
    }
};

const createNewSession = async (token, endPointUrl) => {
    try {
        endPointUrl += "new";

        const response = await fetch(endPointUrl, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Authorization: `Bearer ${token}`,
            },
            body: JSON.stringify({
                quality: "medium",
                avatar_name: heygenAvatarId, // defined in php file
                voice: {
                    voice_id: null,
                    rate: 1.0,
                },
                version: "v2",
                video_encoding: "H264",
            }),
        });
        if (!response.ok) {
            throw new Error("Network response was not ok");
        }
        const data = await response.json();
        if (data.data && data.data.access_token) {
            return data.data; // return the entire session info
        } else {
            if (data.error) {
                console.error("Error creating new session:", data.error);
            }
            throw new Error("Failed to create new session");
        }
    } catch (error) {
        console.error("Error creating new session:", error);
        return null;
    }
};

const talkEnded = (stopFlag = false) => {
    // startButton.disabled = false;
    // startButton.classList.remove("d-none");

    if (stopFlag) {
        recordingIntimer.classList.add("d-none");
        if (recordingCountdownInterval) {
            clearInterval(recordingCountdownInterval);
            recordingCountdownInterval = null;
        }
        return;
    }
    // start recording after 2 seconds
    if (recordingIntimer) {
        recordingIntimer.innerHTML = "";
        recordingIntimer.classList.remove("d-none");
        let countdown = 2;
        recordingIntimer.textContent = `Recording starts in ${countdown} seconds`;
        recordingCountdownInterval = setInterval(async () => {
            countdown--;
            if (countdown > 0) {
                recordingIntimer.textContent = `Recording starts in ${countdown} second${countdown > 1 ? "s" : ""}`;
            } else {
                recordingIntimer.classList.add("d-none");
                clearInterval(recordingCountdownInterval);
                recordingCountdownInterval = null;
                await startRecording(); // defined in videoStream.js
            }
        }, 1000);
    }
};

const talkStarted = (aiText) => {
    if (transcriptObj && transcriptObj.user) {
        transcriptTextArr.push(transcriptObj);
    }

    transcriptObj = {
        assistant: aiText,
        user: "",
    };

    startButton.disabled = true;
    startButton.classList.add("d-none");
};

const liveKit = async (sessionInfo) => {
    try {
        const room = new LivekitClient.Room({
            adaptiveStream: true,
            dynacast: true,
            videoCaptureDefaults: {
                resolution: LivekitClient.VideoPresets.h720.resolution,
            },
        });

        const mediaStream = new MediaStream();

        // handle room events
        room.on(LivekitClient.RoomEvent.DataReceived, (message) => {
            try {
                const data = new TextDecoder().decode(message);
                const json = JSON.parse(data);
                console.log("Room message:", json);

                updateChromaKeyState();

                if (json.type === "avatar_stop_talking") {
                    console.log("Avatar finished speaking livekit: avatar_stop_talking");
                    talkEnded();
                }
            } catch (error) {
                console.error("Error parsing room data:", error);
            }
        });

        // handle media streams
        room.on(LivekitClient.RoomEvent.TrackSubscribed, (track) => {
            if (track.kind === "video" || track.kind === "audio") {
                mediaStream.addTrack(track.mediaStreamTrack);
                console.log("Track subscribed:", track.kind);

                if (mediaStream.getVideoTracks().length > 0 && mediaStream.getAudioTracks().length > 0) {
                    if (mediaElement) {
                        mediaElement.srcObject = mediaStream;
                    }
                }
            }
        });

        // handle media stream removals
        room.on(LivekitClient.RoomEvent.TrackUnsubscribed, (track) => {
            if (track.kind === "video" || track.kind === "audio") {
                mediaStream.removeTrack(track.mediaStreamTrack);
                console.log("Track unsubscribed:", track.kind);
            }
        });

        // handle disconnections
        room.on(LivekitClient.RoomEvent.Disconnected, (reason) => {
            console.log("Disconnected from room:", reason);
            if (mediaElement) {
                mediaElement.srcObject = null;
            }
        });

        // prepare connection and then return room const.
        await room.prepareConnection(sessionInfo.url, sessionInfo.access_token);
        console.log("Connecting prepared:", sessionInfo.url);
        return room;
    } catch (error) {
        console.error("Error in liveKit function:", error);
        return null;
    }
};

const startStreamingSession = async (endPointUrl, token, sessionInfo) => {
    try {
        await fetch(endPointUrl + "start", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Authorization: `Bearer ${token}`,
            },
            body: JSON.stringify({
                session_id: sessionInfo.session_id,
            }),
        });
    } catch (error) {
        console.error("Error starting streaming session:", error);
    }
};

const closeHeygenSession = async () => {
    try {
        talkEnded(true); // stop any pending recording countdown
        if (!sessionInfo?.session_id) {
            console.warn("No active session to close.");
            return;
        }
        if (!token) {
            token = await getSessionToken();
            if (!token) {
                console.error("Failed to obtain session token for closing session");
                return;
            }
        }
        await fetch(endPointUrl + "stop", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Authorization: `Bearer ${token}`,
            },
            body: JSON.stringify({
                session_id: sessionInfo.session_id,
            }),
        });
        if (mediaElement) {
            mediaElement.srcObject = null;
        }
        // Close WebSocket
        // if (ws) {
        //     ws.close();
        // }
        // Disconnect from LiveKit room
        if (room) {
            await room.disconnect();
        }
        console.log("Session closed successfully");
    } catch (error) {
        console.error("Error closing session:", error);
    }
};

const sendMessage = async (message, taskType) => {
    try {
        // Wait for session to be ready
        let attempts = 0;
        while ((!sessionInfo?.session_id || !sessionStarted) && attempts < 100) {
            await new Promise((resolve) => setTimeout(resolve, 100));
            attempts++;
        }

        if (!sessionInfo?.session_id) {
            console.warn("No active session. Cannot send message.");
            return false;
        }

        if (!sessionStarted) {
            console.warn("Session not started yet. Cannot send message.");
            return false;
        }
        talkStarted(message);
        const response = await fetch(endPointUrl + "task", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Authorization: `Bearer ${token}`,
            },
            body: JSON.stringify({
                session_id: sessionInfo.session_id,
                text: message,
                task_type: taskType,
            }),
        });
        if (response.ok) {
            console.log(`Sent text (${taskType}): ${message}`);
            return true;
        } else {
            console.error("Failed to send message:", response.status);
            return false;
        }
    } catch (error) {
        console.error("Error sending message:", error);
        return false;
    }
};

const updateChromaKeyState = () => {
    if (!mediaElement.srcObject) return;
    setupChromaKey(mediaElement, canvasElement, {
        minHue: 60,
        maxHue: 180,
        minSaturation: 0.8,
        threshold: 1.0,
    });
};

const setupChromaKey = (sourceVideo, targetCanvas, options) => {
    targetCanvas.style.display = "block";
    sourceVideo.style.display = "none";
    applyChromaKey(sourceVideo, targetCanvas, options);
    return () => {
        targetCanvas.style.display = "none";
        sourceVideo.style.display = "block";
    };
};

const applyChromaKey = (sourceVideo, targetCanvas, options) => {
    const ctx = targetCanvas.getContext("2d");
    const { minHue, maxHue, minSaturation, threshold } = options;
    let animationId;

    const processFrame = () => {
        if (sourceVideo.paused || sourceVideo.ended) {
            animationId = requestAnimationFrame(processFrame);
            return;
        }
        targetCanvas.width = sourceVideo.videoWidth;
        targetCanvas.height = sourceVideo.videoHeight;
        ctx.drawImage(sourceVideo, 0, 0, targetCanvas.width, targetCanvas.height);
        const frame = ctx.getImageData(0, 0, targetCanvas.width, targetCanvas.height);
        const length = frame.data.length;

        for (let i = 0; i < length; i += 4) {
            const r = frame.data[i];
            const g = frame.data[i + 1];
            const b = frame.data[i + 2];

            const max = Math.max(r, g, b);
            const min = Math.min(r, g, b);
            const delta = max - min;

            let hue = 0;
            if (delta !== 0) {
                if (max === r) {
                    hue = ((g - b) / delta) % 6;
                } else if (max === g) {
                    hue = (b - r) / delta + 2;
                } else {
                    hue = (r - g) / delta + 4;
                }
                hue = Math.round(hue * 60);
                if (hue < 0) hue += 360;
            }

            const saturation = max === 0 ? 0 : delta / max;

            if (hue >= minHue && hue <= maxHue && saturation >= minSaturation) {
                //frame.data[i + 3] = frame.data[i + 3] * (1 - threshold);
                frame.data[i + 3] = 0; // Make pixel transparent
            }
        }
        ctx.putImageData(frame, 0, 0);
        animationId = requestAnimationFrame(processFrame);
    };

    processFrame();
    return () => {
        // Cleanup if needed
        if (animationId) {
            cancelAnimationFrame(animationId);
        }
    };
};

// Global variables and initialization
const endPointUrl = "https://api.heygen.com/v1/streaming.";
let mediaElement, canvasElement, token, sessionInfo, room, ws;
let isAvatarSpeaking = false;
let sessionStarted = false;
let recordingIntimer = null;
let recordingCountdownInterval = null;

// run when dom is loaded
window.addEventListener("load", async () => {
    mediaElement = document.getElementById("mediaElement");
    canvasElement = document.getElementById("avatarCanvas");
    recordingIntimer = document.getElementById("recordingIntimer");

    if (!mediaElement || !canvasElement) {
        console.error("Required DOM elements not found");
        return;
    }

    const lang = typeof LANG !== "undefined" && LANG?.length >= 2 ? LANG.substring(0, 2) : "en";

    try {
        document.getElementById("loadingOverlay").style.display = "flex";
        token = await getSessionToken();
        if (!token) {
            console.error("Failed to obtain session token");
            return;
        }

        sessionInfo = await createNewSession(token, endPointUrl);
        if (!sessionInfo) {
            console.error("Failed to create new session");
            return;
        }

        room = await liveKit(sessionInfo);
        if (!room) {
            console.error("Failed to initialize LiveKit room");
            return;
        }

        //ws = await connectWebSocket(endPointUrl, token, sessionInfo, lang);
        await startStreamingSession(endPointUrl, token, sessionInfo);
        await room.connect(sessionInfo.url, sessionInfo.access_token);
        sessionStarted = true;
        console.log("HeyGen integration initialized successfully");
        document.getElementById("loadingOverlay").style.display = "none";
        sendMessage(welcomeMessage, "repeat");
    } catch (error) {
        console.error("Error during initialization:", error);
    }
});

// when page unloads
window.addEventListener("beforeunload", async () => {
    if (sessionInfo) {
        await closeHeygenSession();
    }
});
