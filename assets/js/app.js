const updateSmileBar = (percentage) => {
    const smileProgressBar = document.getElementById("smileProgressBar");
    smileProgressBar.style.width = `${percentage}%`;
    smileProgressBar.setAttribute("aria-valuenow", percentage);
    // 😐 Neutral, 🙂 Slight smile, 😄 Great smile
    let smileText = "😐 Neutral";
    if (percentage >= 60) {
        smileText = "😄 Great smile";
    } else if (percentage >= 30) {
        smileText = "🙂 Slight smile";
    }
    const progressBarText = document.getElementById("progressBarText");
    progressBarText.textContent = `Smile Indicator: ${smileText}`;
};

const setProgressBar = (percentage) => {
    progressBar = percentage; // defined in simulation.php
    updateProgressBarUI(percentage);
};

const updateProgressBarUI = (percentage) => {
    const analysisProgressBar = document.getElementById("analysisProgressBar");
    if (percentage <= 100) {
        analysisProgressBar.style.width = `${percentage}%`;
        analysisProgressBar.setAttribute("aria-valuenow", percentage);
    }
    // hide progress bar when complete after a short delay
    if (percentage >= 100) {
        setTimeout(() => {
            document.getElementById("analysisProgress").classList.add("d-none");
            document.getElementById("analyzingMessage").classList.add("d-none");
        }, 800);
    }
};
