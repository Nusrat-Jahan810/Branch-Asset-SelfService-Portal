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
       STATUS FILTER
       ========================= */

    const statusFilter =
        document.getElementById("statusFilter");

    const table =
        document.getElementById("requestTable");

    if (statusFilter && table) {

        statusFilter.addEventListener(
            "change",
            function () {

                const selectedStatus = this.value;

                const rows =
                    table.querySelectorAll("tbody tr");

                rows.forEach(function (row) {

                    const rowStatus =
                        row.getAttribute("data-status");

                    if (
                        selectedStatus === "all" ||
                        rowStatus === selectedStatus
                    ) {

                        row.style.display = "";

                    } else {

                        row.style.display = "none";

                    }

                });

            }
        );

    }

});


/* =========================
   SHOW REQUEST DETAILS
   ========================= */

function showRequestDetails(request) {

    document.getElementById("modalRequestId").textContent =
        "Request #" + request.request_id;


    document.getElementById("modalStatus").textContent =
        request.status || "N/A";


    document.getElementById("modalAssetCode").textContent =
        request.asset_code || "N/A";


    document.getElementById("modalCategory").textContent =
        request.category_name || "N/A";


    document.getElementById("modalBrandModel").textContent =
        ((request.brand || "") + " " + (request.model || "")).trim()
        || "N/A";


    document.getElementById("modalSerial").textContent =
        request.serial_number || "N/A";


    document.getElementById("modalReason").textContent =
        request.reason || "N/A";


    document.getElementById("modalRequestDate").textContent =
        request.request_date || "N/A";


    document.getElementById("modalRemarks").textContent =
        request.remarks || "No remarks provided.";


    const managerRemarks =
        document.getElementById("modalManagerRemarks");


    if (request.manager_remarks) {

        managerRemarks.textContent =
            request.manager_remarks;

    } else {

        managerRemarks.textContent =
            "No manager remarks provided.";

    }


    const decisionBox =
        document.getElementById("decisionBox");


    const managerBox =
        document.getElementById("managerBox");


    if (request.status === "Pending") {

        decisionBox.style.display = "none";

        managerBox.style.display = "none";

    } else {

        decisionBox.style.display = "grid";

        managerBox.style.display = "block";


        document.getElementById("modalApprover").textContent =
            request.approver_name || "N/A";


        document.getElementById("modalDecisionDate").textContent =
            request.decision_date || "N/A";

    }


    /* Show modal */

    document
        .getElementById("detailsModal")
        .classList.add("show");

}


/* =========================
   CLOSE MODAL
   ========================= */

function closeModal() {

    document
        .getElementById("detailsModal")
        .classList.remove("show");

}


/* =========================
   CLOSE WHEN CLICKING OUTSIDE
   ========================= */

document.addEventListener("click", function (event) {

    const modal =
        document.getElementById("detailsModal");

    if (
        event.target === modal
    ) {
        closeModal();
    }

});


/* =========================
   ESC KEY
   ========================= */

document.addEventListener("keydown", function (event) {

    if (event.key === "Escape") {
        closeModal();
    }

});