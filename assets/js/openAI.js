// Fetch ephemeral OpenAI API key from the server
const fetchOpenAIKey = async () => {
    try {
        const response = await fetch(webRoot + "ajax/get-openai-key.php", {
            method: "GET",
            headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        });
        if (!response.ok) {
            throw new Error("Failed to fetch OpenAI API key");
        }
        const data = await response.json();
        if (data.success) {
            return data.token;
        } else {
            throw new Error("Failed to get session token");
        }
        //return data.apiKey; // Assuming the server responds with { apiKey: 'your-key' }
    } catch (error) {
        console.error("Error fetching OpenAI API key:", error);
        return null;
    }
};
const finalAnalysis = async (transcript, activeSimulation) => {
    if (!transcript || transcript.trim() === "") {
        console.warn("Empty transcript. Skipping final analysis.");
        return null;
    }
    try {
        const bodyData = {
            transcript: transcript,
            simulation: activeSimulation,
        };
        const response = await fetch(webRoot + "ajax/openai-transcript-analysis.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify(bodyData),
        });
        if (!response.ok) {
            throw new Error("Failed to get final analysis from OpenAI");
        }
        const data = await response.json();
        if (data.success) {
            //console.log("Final analysis result:", data.response);
            return { score: data.response.score, summary: data.response.summary };
        } else {
            if (data.airesponse !== undefined) {
                console.warn("OpenAI final analysis error response:", data.airesponse);
            }
            throw new Error("Final analysis API error: " + data.msg);
        }
    } catch (error) {
        console.error("Error in finalAnalysis:", error);
        return null;
    }
};

const dialogueQualityAnalysis = async (transcript) => {
    if (!transcript || transcript.trim() === "") {
        console.warn("Empty transcript. Skipping final analysis.");
        return null;
    }
    try {
        const bodyData = {
            transcript: transcript,
        };
        const response = await fetch(webRoot + "ajax/openai-dialogue-analysis.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify(bodyData),
        });
        if (!response.ok) {
            throw new Error("Failed to get dialogue analysis from OpenAI");
        }
        const data = await response.json();
        if (data.success) {
            return { score: data.response.score };
        } else {
            if (data.airesponse !== undefined) {
                console.warn("OpenAI dialogue analysis error response:", data.airesponse);
            }
            throw new Error("Dialogue analysis API error: " + data.msg);
        }
    } catch (error) {
        console.error("Error in dialogueAnalysis:", error);
        return null;
    }
};

const chatCompletionWithOpenAI = async (userMessage, freshSession = false, systemMessage = "") => {
    if (userMessage.trim() === "") {
        console.warn("Empty user message. Skipping OpenAI request.");
        return null;
    }
    try {
        let bodyData = {
            message: userMessage,
            freshSession: freshSession ? 1 : 0,
        };
        if (systemMessage.trim() !== "") {
            bodyData.systemMessage = systemMessage;
        }
        const response = await fetch(webRoot + "ajax/openai-response.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify(bodyData),
        });
        if (!response.ok) {
            throw new Error("Failed to get response from OpenAI");
        }
        const data = await response.json();
        if (data.success) {
            return data.response;
        } else {
            throw new Error("OpenAI API error: " + data.msg);
        }
    } catch (error) {
        console.error("Error in chatCompletionWithOpenAI:", error);
        return null;
    }
};

const openAISocket = async () => {
    if (!ephemeralOpenAIKey) {
        console.error("No OpenAI API key available.");
        return;
    }

    const socket = new WebSocket("wss://api.openai.com/v1/realtime?model=gpt-realtime-mini", ["realtime", "openai-insecure-api-key." + ephemeralOpenAIKey]);
    socket.onopen = async () => {
        console.log("Connected to OpenAI Realtime API");
    };
    socket.onerror = (error) => {
        console.error("WebSocket error:", error);
    };
    socket.onclose = (event) => {
        console.log("WebSocket connection closed:", event);
    };

    // single message handler
    socket.onmessage = (event) => {
        const data = JSON.parse(event.data);

        //"{\"type\":\"response.output_text.done\",\"event_id\":\"event_CXM0dZAM3Cujq0LpV96Hf\",\"response_id\":\"resp_CXM0cTcLCGaDTbdBalNTY\",\"item_id\":\"item_CXM0dOgmqxROrzlrEQ3pr\",\"output_index\":0,\"content_index\":0,\"text\":\"{\\\"smile_rating\\\":65}\"}"
        // handle smile analysis
        if (data.type === "response.output_text.done" && data.text?.includes("smile_rating")) {
            try {
                const smileObj = JSON.parse(data.text);
                console.log("Smile analysis result:", smileObj);
                updateSmileBar(smileObj.smile_rating); // defined in app.js
                // save smile data for later analysis
                smileDataArr.push(smileObj.smile_rating); // defined in php file
            } catch (e) {
                console.warn("Invalid JSON, raw output:", data.text);
            }
            return;
        }

        //handle chat responses
        if (data.type === "response.output_text.done") {
            console.log("OpenAI response:", data.text);
            const outputText = data.text.replace(/[—\n]/g, "").trim();

            window.dispatchEvent(
                new CustomEvent("openai-response", {
                    detail: { text: outputText },
                })
            );
        }
    };

    return socket;
};

const analyzeImaegeWithOpenAI = async (imageDataUrl) => {
    if (!ephemeralOpenAIKey) {
        console.error("No OpenAI API key available.");
        return;
    }

    const socket = openAISocketInstance;

    if (socket.readyState !== WebSocket.OPEN) {
        console.error("WebSocket is not open.");
        return;
    }

    const userText = `Analyze the face in this image screenshot (taken from a video call) and score:
    - 90-100: Big, enthusiastic smile with visible teeth.
    - 70-89: Natural, genuine smile (mouth corners raised, eyes engaged).
    - 50-69: Slight smile (subtle mouth curve, friendly expression).
    - 30-49: Neutral but pleasant expression.
    - 0-29: Serious, frowning, or negative expression.

    Important: 
    - A natural, professional smile with raised mouth corners should score 75-85.
    - Be realistic - most engaged professionals score 70-90.

    Output only JSON {"smile_rating": number}. Do not include any explanation.
    `;

    const requestMessage = {
        type: "response.create",
        response: {
            instructions: "You are an expert at analyzing facial expressions in video calls. Be generous and realistic with scoring - most people in professional video calls score 70-90 for normal engagement.",
            conversation: "none",
            output_modalities: ["text"],
            metadata: {
                response_purpose: "image_analysis",
            },
            input: [
                {
                    type: "message",
                    role: "user",
                    content: [
                        { type: "input_image", image_url: imageDataUrl },
                        { type: "input_text", text: userText },
                    ],
                },
            ],
        },
    };

    socket.send(JSON.stringify(requestMessage));
};

const chatWithOpenAI = async (userText, freshSession = false, systemMessage = "", callback) => {
    if (!ephemeralOpenAIKey) {
        console.error("No OpenAI API key available.");
        return;
    }

    const socket = openAISocketInstance;

    if (socket.readyState !== WebSocket.OPEN) {
        console.error("WebSocket is not open.");
        return;
    }

    const inputArr = [];

    if (freshSession && systemMessage) {
        inputArr.push({
            type: "message",
            role: "system",
            content: [{ type: "input_text", text: "Do not add any kind of markup or HTML tags in your responses. It should be plain text only" }],
        });
    }
    inputArr.push({
        type: "message",
        role: "user",
        content: [{ type: "input_text", text: userText }],
    });

    const requestMessage = {
        type: "response.create",
        response: {
            instructions: systemMessage || "You are a helpful assistant.",
            conversation: freshSession ? "none" : "auto",
            output_modalities: ["text"],
            input: inputArr,
        },
    };

    const responseHandler = (event) => {
        window.removeEventListener("openai-response", responseHandler);
        if (callback) {
            callback(event.detail.text);
        }
    };
    window.addEventListener("openai-response", responseHandler);

    socket.send(JSON.stringify(requestMessage));
};

const closeOpenAISession = async () => {
    if (openAISocketInstance) {
        openAISocketInstance.close();
        openAISocketInstance = null;
        console.log("Closed OpenAI WebSocket session.");
    }

    ephemeralOpenAIKey = null;
};

let ephemeralOpenAIKey = null;
let openAISocketInstance = null;
// run when dom is loaded
window.addEventListener("load", async () => {
    ephemeralOpenAIKey = await fetchOpenAIKey();
    if (ephemeralOpenAIKey) {
        openAISocketInstance = await openAISocket();
    }
});

window.addEventListener("beforeunload", async () => {
    await closeOpenAISession();
});
