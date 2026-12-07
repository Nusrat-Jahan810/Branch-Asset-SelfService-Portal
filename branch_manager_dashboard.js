document.addEventListener("DOMContentLoaded", function () {

    console.log("Branch Manager Dashboard JS loaded");


    /*
    |--------------------------------------------------------------------------
    | Display today's date
    |--------------------------------------------------------------------------
    */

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


    /*
    |--------------------------------------------------------------------------
    | Get dashboard data from PHP
    |--------------------------------------------------------------------------
    */

    fetch("dashboard_data.php")

        .then(response => {

            if (!response.ok) {
                throw new Error("Server error: " + response.status);
            }

            return response.json();

        })

        .then(data => {

            console.log("Dashboard response:", data);


            /*
            |--------------------------------------------------------------------------
            | Check response
            |--------------------------------------------------------------------------
            */

            if (!data.success) {

                alert(data.message);

                window.location.href = "login.html";

                return;
            }


            /*
            |--------------------------------------------------------------------------
            | Statistics
            |--------------------------------------------------------------------------
            */

            document.getElementById("statPending").textContent =
                data.stats.pending;

            document.getElementById("statApproved").textContent =
                data.stats.approved;

            document.getElementById("statRejected").textContent =
                data.stats.rejected;

            document.getElementById("statTotal").textContent =
                data.stats.total;


            /*
            |--------------------------------------------------------------------------
            | Branch information
            |--------------------------------------------------------------------------
            */

            console.log(
                "Branch:",
                data.branch
            );


            /*
            |--------------------------------------------------------------------------
            | Request table
            |--------------------------------------------------------------------------
            */

            const tableBody =
                document.querySelector(
                    "#recentRequestsTable tbody"
                );


            if (!tableBody) {
                console.error("Table body not found");
                return;
            }


            tableBody.innerHTML = "";


            /*
            |--------------------------------------------------------------------------
            | No requests
            |--------------------------------------------------------------------------
            */

            if (data.requests.length === 0) {

                tableBody.innerHTML = `
                    <tr>
                        <td colspan="7"
                            style="text-align:center; padding:20px;">
                            No return requests found.
                        </td>
                    </tr>
                `;

                return;
            }


            /*
            |--------------------------------------------------------------------------
            | Display requests
            |--------------------------------------------------------------------------
            */

            data.requests.forEach(request => {


                /*
                | Create Asset Name
                */

                const assetName =
                    `${request.category_name || ""} - ${request.brand || ""} ${request.model || ""}`
                    .replace(/\s+/g, " ")
                    .replace("-  ", "- ")
                    .trim();


                /*
                | Status CSS class
                */

                let statusClass = "badge-pending";


                if (request.status === "Approved") {

                    statusClass = "badge-approved";

                }

                else if (request.status === "Rejected") {

                    statusClass = "badge-rejected";

                }


                /*
                | Create table row
                */

                const row =
                    document.createElement("tr");


                row.innerHTML = `

                    <td>
                        ${request.request_id}
                    </td>

                    <td>
                        ${request.asset_code || "N/A"}
                    </td>

                    <td>
                        ${assetName || "N/A"}
                    </td>

                    <td>
                        ${request.requested_by || "N/A"}
                    </td>

                    <td>
                        ${request.request_date || "N/A"}
                    </td>

                    <td>
                        <span class="badge ${statusClass}">
                            ${request.status}
                        </span>
                    </td>

                    <td>
                        <a
                            class="btn-view"
                            href="branch_manager_review_request.html?id=${request.request_id}"
                        >
                            View
                        </a>
                    </td>

                `;


                tableBody.appendChild(row);

            });

        })


        /*
        |--------------------------------------------------------------------------
        | Error handling
        |--------------------------------------------------------------------------
        */

        .catch(error => {

            console.error(
                "Dashboard loading error:",
                error
            );

        });

});