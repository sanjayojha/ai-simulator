const pronunciationAnalysis = async () => {
    try {
        const response = await fetch("ajax/speechace-analysis.php", {
            method: "POST",
            headers: {
                "X-Requested-With": "XMLHttpRequest",
            },
        });

        if (!response.ok) {
            throw new Error("Speechace analysis request failed with status " + response.status);
        }

        const result = await response.json();

        if (result.success && result.html) {
            return result.html;
        }

        return result;
    } catch (error) {
        console.error("Error uploading:", error);
        throw error;
    }
};
