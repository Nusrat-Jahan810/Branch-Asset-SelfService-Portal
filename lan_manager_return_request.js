document.addEventListener("DOMContentLoaded", function () {

    /* =========================
       CURRENT DATE
       ========================= */
    const dateElement = document.getElementById("currentDate");

    if (dateElement) {
        const today = new Date();

        dateElement.textContent = today.toLocaleDateString(
            "en-US",
            {
                weekday: "long",
                year: "numeric",
                month: "long",
                day: "numeric"
            }
        );
    }


    /* =========================
       CHARACTER COUNTER
       ========================= */
    const remarks = document.getElementById("remarks");
    const characterCount = document.getElementById("characterCount");

    if (remarks && characterCount) {

        function updateCharacterCount() {
            characterCount.textContent = remarks.value.length;
        }

        remarks.addEventListener(
            "input",
            updateCharacterCount
        );

        updateCharacterCount();
    }


    /* =========================
       FORM SUBMISSION
       ========================= */
    const form = document.getElementById("returnRequestForm");
    const submitBtn = document.getElementById("submitBtn");

    if (form && submitBtn) {

        form.addEventListener("submit", function (event) {

            const reason = document.getElementById("reason").value;
            const remarksValue = remarks.value.trim();

            if (!reason) {
                event.preventDefault();
                alert("Please select a reason.");
                return;
            }

            if (!remarksValue) {
                event.preventDefault();
                alert("Please enter remarks.");
                return;
            }

            if (remarksValue.length > 48) {
                event.preventDefault();
                alert("Remarks cannot exceed 48 characters.");
                return;
            }

            const confirmed = confirm(
                "Are you sure you want to submit this return request?"
            );

            if (!confirmed) {
                event.preventDefault();
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = "Submitting...";

        });
    }

});