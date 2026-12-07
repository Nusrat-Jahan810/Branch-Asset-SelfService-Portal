document.addEventListener("DOMContentLoaded", function () {

    console.log("Review Request JS loaded");


    /*
    |--------------------------------------------------------------------------
    | Get request ID from URL
    |--------------------------------------------------------------------------
    */

    const urlParams = new URLSearchParams(
        window.location.search
    );

    const requestId = urlParams.get("id");


    if (!requestId) {

        alert("No request ID was provided.");

        window.location.href =
            "branch_manager_dashboard.html";

        return;
    }


    /*
    |--------------------------------------------------------------------------
    | Load request information
    |--------------------------------------------------------------------------
    */

    fetch(
        "review_request.php?id=" +
        encodeURIComponent(requestId)
    )

    .then(response => {

        if (!response.ok) {
            throw new Error(
                "Server error: " + response.status
            );
        }

        return response.json();

    })

    .then(data => {

        console.log(
            "Request data:",
            data
        );


        if (!data.success) {

            alert(data.message);

            window.location.href =
                "branch_manager_dashboard.html";

            return;
        }


        const request = data.request;


        /*
        |--------------------------------------------------------------------------
        | Asset information
        |--------------------------------------------------------------------------
        */

        document.getElementById("assetCode").textContent =
            request.asset_code || "N/A";


        document.getElementById("assetName").textContent =
            (
                (request.category_name || "") +
                " - " +
                (request.brand || "") +
                " " +
                (request.model || "")
            ).trim();


        document.getElementById("assetCategory").textContent =
            request.category_name || "N/A";


        document.getElementById("assetBrandModel").textContent =
            (
                (request.brand || "") +
                " / " +
                (request.model || "")
            );


        document.getElementById("assetSerial").textContent =
            request.serial_number || "N/A";


        document.getElementById("assetPurchase").textContent =
            request.purchase_date || "N/A";


        document.getElementById("assetWarranty").textContent =
            request.warranty || "N/A";


        document.getElementById("assetBranch").textContent =
            request.branch_name || "N/A";


        /*
        |--------------------------------------------------------------------------
        | Custodian
        |--------------------------------------------------------------------------
        |
        | For now, requested_by is the available user relationship.
        |--------------------------------------------------------------------------
        */

        document.getElementById("assetCustodian").textContent =
            request.requester_name || "N/A";


        document.getElementById("assetStatus").textContent =
            request.asset_status || "N/A";


        /*
        |--------------------------------------------------------------------------
        | Request information
        |--------------------------------------------------------------------------
        */

        document.getElementById("reqId").textContent =
            request.request_id;


        document.getElementById("reqBy").textContent =
            request.requester_name || "N/A";


        document.getElementById("reqDate").textContent =
            request.request_date || "N/A";


        document.getElementById("reqReason").textContent =
            request.reason || "N/A";


        document.getElementById("reqRemarks").textContent =
            request.remarks || "N/A";


        /*
        |--------------------------------------------------------------------------
        | Current status
        |--------------------------------------------------------------------------
        */

        const statusPill =
            document.getElementById(
                "reqStatusPill"
            );


        if (request.status === "Pending") {

            statusPill.textContent =
                "Pending (Manager Approval)";

        } else {

            statusPill.textContent =
                request.status;

        }


        /*
        |--------------------------------------------------------------------------
        | If already decided, disable decision
        |--------------------------------------------------------------------------
        */

        if (request.status !== "Pending") {

            document.getElementById(
                "submitDecisionBtn"
            ).disabled = true;


            document.getElementById(
                "remarksField"
            ).disabled = true;


            document.getElementById(
                "approveOption"
            ).style.opacity = "0.5";


            document.getElementById(
                "rejectOption"
            ).style.opacity = "0.5";

        }


        /*
        |--------------------------------------------------------------------------
        | Existing manager remarks
        |--------------------------------------------------------------------------
        */

        if (request.manager_remarks) {

            document.getElementById(
                "remarksField"
            ).value = request.manager_remarks;


            document.getElementById(
                "charCount"
            ).textContent =
                request.manager_remarks.length +
                " / 500";

        }

    })


    .catch(error => {

        console.error(
            "Error loading request:",
            error
        );

        alert(
            "Unable to load request information."
        );

    });


    /*
    |--------------------------------------------------------------------------
    | Approve / Reject selection
    |--------------------------------------------------------------------------
    */

    const approveOption =
        document.getElementById(
            "approveOption"
        );


    const rejectOption =
        document.getElementById(
            "rejectOption"
        );


    const approveRadio =
        document.querySelector(
            'input[name="decision"][value="approve"]'
        );


    const rejectRadio =
        document.querySelector(
            'input[name="decision"][value="reject"]'
        );


    approveOption.addEventListener(
        "click",
        function () {

            approveRadio.checked = true;

            approveOption.classList.add(
                "selected"
            );

            rejectOption.classList.remove(
                "selected"
            );

        }
    );


    rejectOption.addEventListener(
        "click",
        function () {

            rejectRadio.checked = true;

            rejectOption.classList.add(
                "selected"
            );

            approveOption.classList.remove(
                "selected"
            );

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Submit Decision
    |--------------------------------------------------------------------------
    */

    const submitButton =
        document.getElementById(
            "submitDecisionBtn"
        );


    submitButton.addEventListener(
        "click",
        function () {

            const decision =
                document.querySelector(
                    'input[name="decision"]:checked'
                ).value;


            const managerRemarks =
                document.getElementById(
                    "remarksField"
                ).value.trim();


            /*
            | Confirmation
            */

            const decisionText =
                decision === "approve"
                    ? "approve"
                    : "reject";


            const confirmed =
                confirm(
                    "Are you sure you want to " +
                    decisionText +
                    " this request?"
                );


            if (!confirmed) {
                return;
            }


            /*
            | Disable button while processing
            */

            submitButton.disabled = true;

            submitButton.textContent =
                "Submitting...";


            /*
            | Send data to PHP
            */

            fetch("submit_decision.php", {

                method: "POST",

                headers: {
                    "Content-Type":
                        "application/json"
                },

                body: JSON.stringify({

                    request_id:
                        requestId,

                    decision:
                        decision,

                    manager_remarks:
                        managerRemarks

                })

            })


            .then(response => {

                if (!response.ok) {

                    throw new Error(
                        "Server error: " +
                        response.status
                    );

                }

                return response.json();

            })


            .then(data => {

                console.log(
                    "Decision response:",
                    data
                );


                if (!data.success) {

                    alert(data.message);

                    submitButton.disabled =
                        false;

                    submitButton.textContent =
                        "Submit Decision";

                    return;
                }


                /*
                | Success
                */

                alert(data.message);


                /*
                | Return to dashboard
                */

                window.location.href =
                    "branch_manager_dashboard.html";

            })


            .catch(error => {

                console.error(
                    "Decision error:",
                    error
                );


                alert(
                    "An error occurred while submitting the decision."
                );


                submitButton.disabled =
                    false;


                submitButton.textContent =
                    "Submit Decision";

            });

        }
    );

});