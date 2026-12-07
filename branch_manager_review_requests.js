document.addEventListener("DOMContentLoaded", function () {

    console.log("Review Requests page loaded");

    const todayDate = document.getElementById("todayDate");

    if (todayDate) {

        const today = new Date();

        todayDate.textContent =
            today.toLocaleDateString("en-GB", {
                day: "2-digit",
                month: "short",
                year: "numeric"
            });

    }

});