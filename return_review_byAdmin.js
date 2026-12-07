function approveReturn(requestId) {

    const confirmation = confirm(
        "Are you sure you want to approve this return request?\n\n" +
        "This will mark the asset as returned and remove it from the branch's active asset records."
    );

    if (!confirmation) {
        return;
    }

    fetch("admin_approve_return.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            request_id: requestId
        })
    })
    .then(response => response.json())
    .then(data => {

        console.log("ICT Admin approval response:", data);

        if (data.success) {

            alert(
                "Return request approved successfully.\n\n" +
                "Asset " + (data.asset_code || "") +
                " has been returned."
            );

            window.location.href = "admin_return_requests.php";

        } else {

            alert(
                "Approval failed:\n\n" +
                data.message
            );
        }

    })
    .catch(error => {

        console.error("Approval error:", error);

        alert(
            "An error occurred while processing the return request."
        );

    });

}