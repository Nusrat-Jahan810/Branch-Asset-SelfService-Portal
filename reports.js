document.addEventListener("DOMContentLoaded", function () {

    const reportType = document.getElementById("reportType");
    const branchFilter = document.getElementById("branchFilter");
    const fromDate = document.getElementById("fromDate");
    const toDate = document.getElementById("toDate");

    const generateBtn = document.getElementById("generateBtn");
    const exportBtn = document.getElementById("exportBtn");

    const statGrid = document.getElementById("statGrid");
    const categoryBars = document.getElementById("categoryBars");
    const branchBars = document.getElementById("branchBars");

    const reportMessage = document.getElementById("reportMessage");

    const detailPanel = document.getElementById("detailPanel");
    const detailTable = document.getElementById("detailTable");


    let currentReport = null;


    // ==========================================
    // LOAD BRANCHES
    // ==========================================

    loadBranches();


    function loadBranches() {

        fetch("report_api.php?action=branches")

            .then(response => response.json())

            .then(data => {

                if (!data.success) {
                    return;
                }

                branchFilter.innerHTML =
                    '<option value="">All Branches</option>';

                data.branches.forEach(branch => {

                    const option = document.createElement("option");

                    option.value = branch.branch_id;

                    option.textContent =
                        branch.branch_name;

                    branchFilter.appendChild(option);

                });

            })

            .catch(error => {

                console.error(
                    "Branch loading error:",
                    error
                );

            });

    }


    // ==========================================
    // GENERATE REPORT
    // ==========================================

    generateBtn.addEventListener("click", function () {

        const type = reportType.value;
        const branch = branchFilter.value;
        const from = fromDate.value;
        const to = toDate.value;


        if (!from || !to) {

            showMessage(
                "Please select From Date and To Date.",
                "error"
            );

            return;
        }


        if (from > to) {

            showMessage(
                "From Date cannot be greater than To Date.",
                "error"
            );

            return;
        }


        generateBtn.disabled = true;

        generateBtn.textContent =
            "Generating...";


        const url =
            "report_api.php?action=generate"
            + "&report_type=" + encodeURIComponent(type)
            + "&branch_id=" + encodeURIComponent(branch)
            + "&from_date=" + encodeURIComponent(from)
            + "&to_date=" + encodeURIComponent(to);


        fetch(url)

            .then(response => response.json())

            .then(data => {

                if (!data.success) {

                    showMessage(
                        data.message || "Unable to generate report.",
                        "error"
                    );

                    return;
                }


                currentReport = data;


                displayStats(data);

                displayCategoryBars(
                    data.category_data
                );

                displayBranchBars(
                    data.branch_data
                );

                displayDetails(
                    data.details,
                    data.report_type
                );


                showMessage(
                    "Report generated successfully.",
                    "success"
                );

            })

            .catch(error => {

                console.error(error);

                showMessage(
                    "Server error. Please check XAMPP and PHP.",
                    "error"
                );

            })

            .finally(() => {

                generateBtn.disabled = false;

                generateBtn.textContent =
                    "Generate Report";

            });

    });


    // ==========================================
    // DISPLAY STAT CARDS
    // ==========================================

    function displayStats(data) {

        const stats = data.stats || {};

        let html = "";


        if (data.report_type === "asset_summary") {

            html += createStatCard(
                "&#128203;",
                "Total Assets",
                stats.total_assets || 0,
                "bg-blue"
            );

            html += createStatCard(
                "&#10004;",
                "Active Assets",
                stats.active_assets || 0,
                "bg-green"
            );

            html += createStatCard(
                "&#8617;",
                "Returned Assets",
                stats.returned_assets || 0,
                "bg-purple"
            );

            html += createStatCard(
                "&#128197;",
                "Warranty Assets",
                stats.warranty_assets || 0,
                "bg-orange"
            );

        }


        else if (data.report_type === "return_requests") {

            html += createStatCard(
                "&#8617;",
                "Total Requests",
                stats.total_requests || 0,
                "bg-blue"
            );

            html += createStatCard(
                "&#8987;",
                "Pending",
                stats.pending || 0,
                "bg-orange"
            );

            html += createStatCard(
                "&#10004;",
                "Approved",
                stats.approved || 0,
                "bg-green"
            );

            html += createStatCard(
                "&#10006;",
                "Rejected",
                stats.rejected || 0,
                "bg-pink"
            );

        }


        else if (data.report_type === "warranty_expiry") {

            html += createStatCard(
                "&#128203;",
                "Total Warranty Assets",
                stats.total_assets || 0,
                "bg-blue"
            );

            html += createStatCard(
                "&#9888;",
                "Expiring Soon",
                stats.expiring_soon || 0,
                "bg-orange"
            );

            html += createStatCard(
                "&#10004;",
                "Valid Warranty",
                stats.valid || 0,
                "bg-green"
            );

            html += createStatCard(
                "&#10006;",
                "Expired",
                stats.expired || 0,
                "bg-pink"
            );

        }


        statGrid.innerHTML = html;

    }


    // ==========================================
    // STAT CARD
    // ==========================================

    function createStatCard(
        icon,
        label,
        value,
        bgClass
    ) {

        return `
            <div class="stat-card">

                <div class="icon-box ${bgClass}">
                    ${icon}
                </div>

                <div>

                    <div class="label">
                        ${label}
                    </div>

                    <div class="value">
                        ${value}
                    </div>

                </div>

            </div>
        `;

    }


    // ==========================================
    // CATEGORY BARS
    // ==========================================

    function displayCategoryBars(data) {

        if (!data || data.length === 0) {

            categoryBars.innerHTML = `
                <div class="no-data">
                    No category data available
                </div>
            `;

            return;
        }


        const max =
            Math.max(
                ...data.map(item =>
                    Number(item.total)
                )
            );


        let html = "";


        data.forEach(item => {

            const total =
                Number(item.total);


            const percentage =
                max > 0
                    ? (total / max) * 100
                    : 0;


            html += `

                <div class="bar-row">

                    <div class="bar-label">

                        <span>
                            ${escapeHtml(item.category_name)}
                        </span>

                        <span>
                            ${total}
                        </span>

                    </div>

                    <div class="bar-background">

                        <div
                            class="bar-fill"
                            style="width:${percentage}%"
                        ></div>

                    </div>

                </div>

            `;

        });


        categoryBars.innerHTML = html;

    }


    // ==========================================
    // BRANCH BARS
    // ==========================================

    function displayBranchBars(data) {

        if (!data || data.length === 0) {

            branchBars.innerHTML = `
                <div class="no-data">
                    No branch data available
                </div>
            `;

            return;
        }


        const max =
            Math.max(
                ...data.map(item =>
                    Number(item.total)
                )
            );


        let html = "";


        data.forEach(item => {

            const total =
                Number(item.total);


            const percentage =
                max > 0
                    ? (total / max) * 100
                    : 0;


            html += `

                <div class="bar-row">

                    <div class="bar-label">

                        <span>
                            ${escapeHtml(item.branch_name)}
                        </span>

                        <span>
                            ${total}
                        </span>

                    </div>

                    <div class="bar-background">

                        <div
                            class="bar-fill"
                            style="width:${percentage}%"
                        ></div>

                    </div>

                </div>

            `;

        });


        branchBars.innerHTML = html;

    }


    // ==========================================
    // DETAIL TABLE
    // ==========================================

    function displayDetails(
        details,
        type
    ) {

        if (!details || details.length === 0) {

            detailPanel.style.display = "block";

            detailTable.innerHTML = `
                <div class="no-data">
                    No records found for selected filters.
                </div>
            `;

            return;
        }


        detailPanel.style.display = "block";


        let html = `
            <table class="report-table">
                <thead>
                    <tr>
        `;


        if (type === "asset_summary") {

    html += `
        <th>Asset ID</th>
        <th>Asset Code</th>
        <th>Category ID</th>
        <th>Category</th>
        <th>Brand</th>
        <th>Model</th>
        <th>Serial Number</th>
        <th>Purchase Date</th>
        <th>Warranty</th>
        <th>EOS</th>
        <th>EOL</th>
        <th>Branch ID</th>
        <th>Branch</th>
        <th>Status</th>
        <th>Last Updated</th>
        <th>Custodian</th>
        <th>Purpose</th>
        <th>Operating System</th>
        <th>Vendor</th>
        <th>Monitor SL</th>
        <th>Cost</th>
        <th>Remarks</th>
    `;

}


        else if (type === "return_requests") {

            html += `
                <th>Request ID</th>
                <th>Asset Code</th>
                <th>Branch</th>
                <th>Request Date</th>
                <th>Status</th>
                <th>Reason</th>
            `;

        }


        else if (type === "warranty_expiry") {

            html += `
                <th>Asset Code</th>
                <th>Category</th>
                <th>Brand</th>
                <th>Purchase Date</th>
                <th>Warranty</th>
                <th>Branch</th>
            `;

        }


        html += `
                    </tr>
                </thead>
                <tbody>
        `;


        details.forEach(row => {

            if (type === "asset_summary") {

    html += `
        <tr>
            <td>${escapeHtml(row.asset_id)}</td>
            <td>${escapeHtml(row.asset_code)}</td>
            <td>${escapeHtml(row.category_id)}</td>
            <td>${escapeHtml(row.category_name)}</td>
            <td>${escapeHtml(row.brand)}</td>
            <td>${escapeHtml(row.model)}</td>
            <td>${escapeHtml(row.serial_number)}</td>
            <td>${escapeHtml(row.purchase_date)}</td>
            <td>${escapeHtml(row.warranty)}</td>
            <td>${escapeHtml(row.EOS)}</td>
            <td>${escapeHtml(row.EOL)}</td>
            <td>${escapeHtml(row.branch_id)}</td>
            <td>${escapeHtml(row.branch_name)}</td>
            <td>${escapeHtml(row.status)}</td>
            <td>${escapeHtml(row.last_updated)}</td>
            <td>${escapeHtml(row.custodian)}</td>
            <td>${escapeHtml(row.purpose)}</td>
            <td>${escapeHtml(row.operating_system)}</td>
            <td>${escapeHtml(row.vendor)}</td>
            <td>${escapeHtml(row.monitor_sl)}</td>
            <td>${escapeHtml(row.cost)}</td>
            <td>${escapeHtml(row.remarks)}</td>
        </tr>
    `;

}


            else if (type === "return_requests") {

                html += `
                    <tr>
                        <td>${escapeHtml(row.request_id)}</td>
                        <td>${escapeHtml(row.asset_code)}</td>
                        <td>${escapeHtml(row.branch_name)}</td>
                        <td>${escapeHtml(row.request_date)}</td>
                        <td>${escapeHtml(row.status)}</td>
                        <td>${escapeHtml(row.reason)}</td>
                    </tr>
                `;

            }


            else if (type === "warranty_expiry") {

                html += `
                    <tr>
                        <td>${escapeHtml(row.asset_code)}</td>
                        <td>${escapeHtml(row.category_name)}</td>
                        <td>${escapeHtml(row.brand)}</td>
                        <td>${escapeHtml(row.purchase_date)}</td>
                        <td>${escapeHtml(row.warranty)}</td>
                        <td>${escapeHtml(row.branch_name)}</td>
                    </tr>
                `;

            }

        });


        html += `
                </tbody>
            </table>
        `;


        detailTable.innerHTML = html;

    }


    // ==========================================
    // EXPORT CSV
    // ==========================================

    exportBtn.addEventListener("click", () => {

    if (!currentReport || !currentReport.details) {
        alert("Please generate a report first.");
        return;
    }

    const details = currentReport.details;

    if (details.length === 0) {
        alert("No data available to export.");
        return;
    }

    const branchName =
    branchFilter.value
        ? branchFilter.options[branchFilter.selectedIndex].text
        : "All Branches";

    const headers = [
        "Asset ID",
        "Asset Code",
        "Category ID",
        "Category",
        "Brand",
        "Model",
        "Serial Number",
        "Purchase Date",
        "Warranty",
        "EOS",
        "EOL",
        "Branch ID",
        "Branch",
        "Status",
        "Last Updated",
        "Custodian",
        "Purpose",
        "Operating System",
        "Vendor",
        "Monitor SL",
        "Cost",
        "Remarks"
    ];

    const rows = details.map(item => [
        item.asset_id,
        item.asset_code,
        item.category_id,
        item.category_name,
        item.brand,
        item.model,
        item.serial_number,
        item.purchase_date,
        item.warranty,
        item.EOS,
        item.EOL,
        item.branch_id,
        item.branch_name,
        item.status,
        item.last_updated,
        item.custodian,
        item.purpose,
        item.operating_system,
        item.vendor,
        item.monitor_sl,
        item.cost,
        item.remarks
    ]);

    const csvRows = [
    ["Branch Name:", branchName],
    [],
    headers,
    ...rows
];

    const csvContent = csvRows
        .map(row =>
            row.map(value => {
                if (value === null || value === undefined) {
                    return "";
                }

                const text = String(value)
                    .replace(/"/g, '""');

                return `"${text}"`;
            }).join(",")
        )
        .join("\n");

    const blob = new Blob(
        ["\uFEFF" + csvContent],
        {
            type: "text/csv;charset=utf-8;"
        }
    );

    const url = URL.createObjectURL(blob);

    const link = document.createElement("a");

    link.href = url;

    link.download =
        "asset_report_" +
        new Date().toISOString().slice(0, 10) +
        ".csv";

    document.body.appendChild(link);

    link.click();

    document.body.removeChild(link);

    URL.revokeObjectURL(url);
});


    // ==========================================
    // MESSAGE
    // ==========================================

    function showMessage(
        message,
        type
    ) {

        reportMessage.textContent =
            message;

        reportMessage.className =
            "report-message " + type;

        reportMessage.style.display =
            "block";


        setTimeout(function () {

            reportMessage.style.display =
                "none";

        }, 4000);

    }


    // ==========================================
    // HTML ESCAPE
    // ==========================================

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

});