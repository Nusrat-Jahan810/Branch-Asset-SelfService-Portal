<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reports - NCC Bank</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="admin_dashboard.css">

<style>
/* Reports page only */
.filter-bar {
    width: 100%;
}

.filter-bar .form-group {
    margin-bottom: 18px;
}

.report-buttons {
    display: flex;
    gap: 5px;
    margin-top: 4px;
}

.report-result {
    display: none;
}

.report-message {
    display: none;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 13.5px;
}

.report-message.success {
    background: #dcf3e3;
    color: #1f9d55;
}

.report-message.error {
    background: #fbe3e0;
    color: #c0392b;
}

.bar-row {
    margin-bottom: 18px;
}

.bar-label {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    margin-bottom: 7px;
}

.bar-label span:first-child {
    font-weight: 600;
}

.bar-label span:last-child {
    font-weight: 700;
}

.bar-background {
    width: 100%;
    height: 10px;
    background: #eeeeee;
    border-radius: 20px;
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    background: var(--maroon);
    border-radius: 20px;
    transition: width 0.4s ease;
}

.no-data {
    text-align: center;
    padding: 30px;
    color: var(--text-muted);
    font-size: 13.5px;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.report-table th {
    text-align: left;
    padding: 11px 10px;
    background: #f7f7f8;
    color: var(--text-muted);
    border-bottom: 1px solid var(--border);
}

.report-table td {
    padding: 11px 10px;
    border-bottom: 1px solid var(--border);
}

@media(max-width:800px) {
    .reports-grid {
        grid-template-columns: 1fr !important;
    }
}
</style>

</head>

<body>

<div class="app-shell">

    <!-- TOP BAR -->
    <div class="topbar">
        <div class="logo-icon"></div>

        <div class="right">
            <span id="adminName">ICT Admin</span>
            <div class="avatar">&#128100;</div>
        </div>
    </div>


    <div class="layout">

        <!-- SIDEBAR -->
        <div class="sidebar">

            <a class="nav-item" href="admin_dashboard.html">
                <span class="nav-icon">&#127968;</span>
                Dashboard
            </a>

            <a class="nav-item" href="manage_assets.php">
                <span class="nav-icon">&#128203;</span>
                Manage Assets
            </a>

            <a class="nav-item" href="admin_return_requests.php">
                <span class="nav-icon">&#8617;</span>
                Return Requests
            </a>

            <a class="nav-item active" href="reports.php">
                <span class="nav-icon">&#128202;</span>
                Reports
            </a>

            <a class="nav-item" href="login.html">
                <span class="nav-icon">&#8594;</span>
                Logout
            </a>

        </div>


        <!-- MAIN CONTENT -->
        <div class="main-content">

            <h1 class="page-title" style="margin-bottom:22px;">
                Reports
            </h1>


            <!-- FILTER PANEL -->
            <div class="panel">

                <div class="filter-bar">

                    <!-- REPORT TYPE -->
                    <div class="form-group">

                        <label>Report Type</label>

                        <select id="reportType">

                            <option value="asset_summary">
                                Asset Summary
                            </option>

                            <option value="return_requests">
                                Return Requests
                            </option>

                            <option value="warranty_expiry">
                                Warranty Expiry
                            </option>

                        </select>

                    </div>


                    <!-- BRANCH -->
                    <div class="form-group">

                        <label>Branch</label>

                        <select id="branchFilter">

                            <option value="">
                                All Branches
                            </option>

                        </select>

                    </div>


                    <!-- FROM DATE -->
                    <div class="form-group">

                        <label>From Date</label>

                        <input
                            type="date"
                            id="fromDate"
                            value="2020-01-01"
                        >

                    </div>


                    <!-- TO DATE -->
                    <div class="form-group">

                        <label>To Date</label>

                        <input
                            type="date"
                            id="toDate"
                            value="2030-12-31"
                        >

                    </div>


                    <!-- BUTTONS -->
                    <div class="report-buttons">

                        <button
                            class="btn btn-maroon"
                            id="generateBtn"
                        >
                            Generate Report
                        </button>

                        <button
                            class="btn btn-outline"
                            id="exportBtn"
                        >
                            Export
                        </button>

                    </div>

                </div>

            </div>


            <!-- MESSAGE -->
            <div
                id="reportMessage"
                class="report-message"
            ></div>


            <!-- STAT CARDS -->
            <div
                class="stat-grid"
                id="statGrid"
            >

                <div class="empty-state">
                    Select filters and click Generate Report
                </div>

            </div>


            <!-- CHARTS -->
            <div
                class="reports-grid"
                style="
                    display:grid;
                    grid-template-columns:1fr 1fr;
                    gap:22px;
                "
            >

                <!-- CATEGORY -->
                <div class="panel">

                    <h3 class="panel-title">
                        Assets by Category
                    </h3>

                    <div id="categoryBars">

                        <div class="empty-state">
                            No report generated
                        </div>

                    </div>

                </div>


                <!-- BRANCH -->
                <div class="panel">

                    <h3 class="panel-title">
                        Assets by Branch
                    </h3>

                    <div id="branchBars">

                        <div class="empty-state">
                            No report generated
                        </div>

                    </div>

                </div>

            </div>


            <!-- DETAIL REPORT -->
            <div
                class="panel report-result"
                id="detailPanel"
            >

                <h3 class="panel-title">
                    Report Details
                </h3>

                <div
                    class="table-wrap"
                    id="detailTable"
                ></div>

            </div>

        </div>

    </div>

</div>


<script src="reports.js"></script>

</body>
</html>
