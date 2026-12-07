document.addEventListener("DOMContentLoaded", function () {

    loadAdminDashboard();

});


function loadAdminDashboard() {

    fetch("admin_dashboard_data.php")

        .then(response => response.json())

        .then(data => {

            console.log("ICT Admin Dashboard Data:", data);


            if (!data.success) {

                console.error(data.message);

                return;
            }


            /* =========================
               ADMIN NAME
               ========================= */

            const adminName =
                document.getElementById("adminName");

            if (adminName) {

                adminName.textContent =
                    data.admin_name || "ICT Admin";

            }


            /* =========================
               STATISTICS
               ========================= */

            const statGrid =
                document.getElementById("statGrid");


            if (statGrid) {

                statGrid.innerHTML = `

                    <div class="stat-card">

                        <div class="stat-icon">
                            &#128203;
                        </div>

                        <div class="stat-info">
                            <div class="stat-label">
                                Total Assets
                            </div>

                            <div class="stat-value">
                                ${data.stats.total_assets}
                            </div>
                        </div>

                    </div>


                    <div class="stat-card">

                        <div class="stat-icon">
                            &#9989;
                        </div>

                        <div class="stat-info">
                            <div class="stat-label">
                                Available Assets
                            </div>

                            <div class="stat-value">
                                ${data.stats.available_assets}
                            </div>
                        </div>

                    </div>


                    <div class="stat-card">

                        <div class="stat-icon">
                            &#127970;
                        </div>

                        <div class="stat-info">
                            <div class="stat-label">
                                Active Branches
                            </div>

                            <div class="stat-value">
                                ${data.stats.total_branches}
                            </div>
                        </div>

                    </div>


                    <div class="stat-card">

                        <div class="stat-icon">
                            &#8617;
                        </div>

                        <div class="stat-info">
                            <div class="stat-label">
                                Return Requests
                            </div>

                            <div class="stat-value">
                                ${data.stats.return_requests}
                            </div>
                        </div>

                    </div>

                `;
            }


            /* =========================
               RETURN REQUEST TABLE
               ========================= */

            const pendingBody =
                document.getElementById("pendingBody");


            if (!pendingBody) {
                return;
            }


            pendingBody.innerHTML = "";


            if (
                !data.return_requests ||
                data.return_requests.length === 0
            ) {

                pendingBody.innerHTML = `

                    <tr>
                        <td colspan="6" class="empty-state">
                            No return requests are waiting for ICT Admin approval.
                        </td>
                    </tr>

                `;

                return;
            }


            data.return_requests.forEach(request => {

                const row =
                    document.createElement("tr");


                row.innerHTML = `

                    <td>
                        ${request.request_id}
                    </td>

                    <td>
                        ${escapeHtml(request.branch_name)}
                    </td>

                    <td>
                        ${escapeHtml(request.asset_code)}
                    </td>

                    <td>
                        ${escapeHtml(request.asset_name)}
                    </td>

                    <td>
                        ${escapeHtml(request.request_date)}
                    </td>

                    <td>

                        <a
                            class="view-btn"
                            href="admin_return_request.php?id=${request.request_id}"
                        >
                            Review
                        </a>

                    </td>

                `;


                pendingBody.appendChild(row);

            });

        })

        .catch(error => {

            console.error(
                "Dashboard loading error:",
                error
            );

        });

}


/* =========================
   BASIC HTML ESCAPING
   ========================= */

function escapeHtml(value) {

    if (value === null || value === undefined) {
        return "";
    }

    return String(value)

        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}