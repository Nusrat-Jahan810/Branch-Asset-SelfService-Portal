function approveReturn(requestId) {

    const confirmation = confirm(
        "Are you sure you want to approve this return request?\n\n" +
        "This will complete the return process and remove the asset " +
        "from the branch asset records."
    );

    if (!confirmation) {
        return;
    }


    const button = document.querySelector(".approve-btn");

    if (button) {
        button.disabled = true;
        button.textContent = "Processing...";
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

        console.log("ICT Admin return response:", data);


        if (!data.success) {

            alert(
                data.message ||
                "Unable to process the return request."
            );

            if (button) {
                button.disabled = false;
                button.textContent = "✓ Approve Return";
            }

            return;
        }


        alert(
            "Return request approved successfully.\n\n" +
            "The asset has been removed from the branch asset records."
        );


        window.location.href =
            "admin_return_requests.php";

    })

    .catch(error => {

        console.error(
            "Return approval error:",
            error
        );

        alert(
            "A system error occurred while processing the return."
        );


        if (button) {
            button.disabled = false;
            button.textContent = "✓ Approve Return";
        }

    });

}