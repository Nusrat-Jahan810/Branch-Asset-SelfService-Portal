<?php
session_start();
require_once "connection.php";

/* Check login */
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

/* Only Branch Manager can access this page */
if (!isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "Branch Manager") {
    die("Unauthorized access.");
}

$branch_id = (int)$_SESSION["branch_id"];

/*
    Get all requests belonging to the logged-in manager's branch.
*/
$sql = "
    SELECT
        rr.request_id,
        rr.asset_id,
        rr.reason,
        rr.remarks,
        rr.request_date,
        rr.status,
        rr.approved_by,
        rr.decision_date,
        rr.manager_remarks,

        ba.asset_code,
        ba.brand,
        ba.model,

        ai.category_name,

        requester.full_name AS requester_name,

        approver.full_name AS approver_name

    FROM request_record rr

    LEFT JOIN branch_asset_portal_csv___asset_data ba
        ON rr.asset_id = ba.asset_id

    LEFT JOIN asset_info ai
        ON ba.category_id = ai.category_id

    LEFT JOIN users requester
        ON rr.requested_by = requester.user_id

    LEFT JOIN users approver
        ON rr.approved_by = approver.user_id

    WHERE rr.branch_id = ?

    ORDER BY rr.request_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $branch_id);
$stmt->execute();

$result = $stmt->get_result();

$requests = [];

while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}

$total_entries = count($requests);

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Request History - Branch Asset Portal | NCC Bank</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="branch_manager_request_history.css">
</head>

<body>

<div class="app-shell">

    <div class="sidebar">

        <div class="brand">

            <div class="welcome">Welcome,</div>

            <div class="role">Branch Manager</div>

        </div>

        <nav>

            <a class="nav-item"
               href="branch_manager_dashboard.html">

                <span class="ic">&#128202;</span>
                Dashboard

            </a>

            <a class="nav-item"
               href="branch_manager_review_requests.php">

                <span class="ic">&#128203;</span>
                Review Requests

            </a>

            <a class="nav-item active"
               href="branch_manager_request_history.php">

                <span class="ic">&#9432;</span>
                Request History

            </a>

            <a class="nav-item"
               href="login.html">

                <span class="ic">&#8618;</span>
                Logout

            </a>

        </nav>

    </div>


    <div class="main">

        <div class="topbar">

            <div class="left">

                <span class="hamburger">

                    <svg width="20" height="20"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>

                    </svg>

                </span>

                <h2>Request History</h2>

            </div>


            <div class="right">

                <span class="date">

                    <svg width="16" height="16"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <rect x="3" y="4"
                              width="18"
                              height="18"
                              rx="2"/>

                        <line x1="16" y1="2"
                              x2="16" y2="6"/>

                        <line x1="8" y1="2"
                              x2="8" y2="6"/>

                        <line x1="3" y1="10"
                              x2="21" y2="10"/>

                    </svg>

                    Date

                </span>


                <div class="avatar-sm">

                    <svg width="18" height="18"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round">

                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>

                        <circle cx="12"
                                cy="7"
                                r="4"/>

                    </svg>

                </div>

            </div>

        </div>


        <div class="content">

            <div class="panel">

                <div class="panel-header">

                    <div>

                        <h3>Request History</h3>

                        <p class="subtitle">
                            View all return requests and their statuses.
                        </p>

                    </div>


                    <button class="btn-export"
                            id="exportBtn"
                            type="button">

                        <svg width="15" height="15"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round">

                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>

                            <polyline points="14 2 14 8 20 8"/>

                        </svg>

                        Export Excel

                    </button>

                </div>


                <!-- FILTERS -->

                <form class="filter-row"
                      id="filterForm"
                      onsubmit="return false;">

                    <div class="filter-group">

                        <label>Status</label>

                        <select id="statusFilter">

                            <option value="">
                                All Status
                            </option>

                            <option value="Approved">
                                Approved
                            </option>

                            <option value="Rejected">
                                Rejected
                            </option>

                            <option value="Pending">
                                Pending
                            </option>

                            <option value="Returned">
                                Returned
                            </option>

                        </select>

                    </div>


                    <div class="filter-group">

                        <label>From Date</label>

                        <input type="date"
                               id="fromDate">

                    </div>


                    <div class="filter-group">

                        <label>To Date</label>

                        <input type="date"
                               id="toDate">

                    </div>


                    <button type="submit"
                            class="btn-filter"
                            id="filterBtn">

                        <svg width="14"
                             height="14"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round">

                            <polygon points="22 3 2 3 10 12 10 19 14 21 14 12 22 3"/>

                        </svg>

                        Filter

                    </button>


                    <button type="button"
                            class="btn-reset"
                            id="resetBtn">

                        <svg width="14"
                             height="14"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round">

                            <polyline points="1 4 1 10 7 10"/>

                            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>

                        </svg>

                        Reset

                    </button>

                </form>


                <!-- TABLE -->

                <div class="table-wrap">

                    <table class="history-table"
                           id="historyTable">

                        <thead>

                            <tr>

                                <th>Request ID</th>

                                <th>Asset Code</th>

                                <th>Asset Name</th>

                                <th>Requested By</th>

                                <th>Request Date</th>

                                <th>Status</th>

                                <th>Remarks</th>

                                <th>Approved By</th>

                                <th>Decision Date</th>

                            </tr>

                        </thead>


                        <tbody id="historyTableBody">

                        <?php if ($total_entries === 0): ?>

                            <tr>

                                <td colspan="9"
                                    style="text-align:center;">

                                    No request history found.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($requests as $request): ?>

                                <?php

                                $status = htmlspecialchars(
                                    $request["status"] ?? ""
                                );

                                $requestDate =
                                    $request["request_date"] ?? "";

                                $decisionDate =
                                    $request["decision_date"] ?? "";

                                $remarks =
                                    trim($request["manager_remarks"] ?? "");

                                /*
                                    If manager remarks are empty,
                                    show original requester remarks.
                                */
                                if ($remarks === "") {
                                    $remarks =
                                        $request["remarks"] ?? "";
                                }

                                ?>

                                <tr
                                    data-status="<?= $status ?>"
                                    data-date="<?= htmlspecialchars(substr($requestDate, 0, 10)) ?>"
                                >

                                    <td>
                                        <?= htmlspecialchars($request["request_id"]) ?>
                                    </td>


                                    <td>
                                        <?= htmlspecialchars($request["asset_code"] ?? "N/A") ?>
                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $request["category_name"] ?? "N/A"
                                        ) ?>

                                        -
                                        <?= htmlspecialchars(
                                            trim(
                                                ($request["brand"] ?? "") .
                                                " " .
                                                ($request["model"] ?? "")
                                            )
                                        ) ?>

                                    </td>


                                    <td>
                                        <?= htmlspecialchars(
                                            $request["requester_name"] ?? "N/A"
                                        ) ?>
                                    </td>


                                    <td>
                                        <?= htmlspecialchars($requestDate) ?>
                                    </td>


                                    <td>

                                        <span class="status-pill status-<?= strtolower($status) ?>">

                                            <?= $status ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $remarks !== ""
                                            ? $remarks
                                            : "—"
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $request["approver_name"] ?? "—"
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $decisionDate !== ""
                                            ? $decisionDate
                                            : "—"
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <!-- TABLE FOOTER -->

                <div class="table-footer">

                    <span id="entryCount">

                        Showing <?= $total_entries > 0 ? "1 to " . $total_entries : "0" ?>
                        of <?= $total_entries ?> entries

                    </span>


                    <div class="pagination">

                        <a href="#" id="prevBtn">&#8249;</a>

                        <a href="#"
                           class="active"
                           id="pageNumber">1</a>

                        <a href="#" id="nextBtn">&#8250;</a>

                    </div>

                </div>

            </div>

        </div>


        <footer class="foot">

            &copy; 2024 NCC Bank PLC. All rights reserved.

        </footer>

    </div>

</div>


<script>

document.addEventListener("DOMContentLoaded", function () {

    const statusFilter =
        document.getElementById("statusFilter");

    const fromDate =
        document.getElementById("fromDate");

    const toDate =
        document.getElementById("toDate");

    const filterBtn =
        document.getElementById("filterBtn");

    const resetBtn =
        document.getElementById("resetBtn");

    const exportBtn =
        document.getElementById("exportBtn");

    const tableBody =
        document.getElementById("historyTableBody");

    const entryCount =
        document.getElementById("entryCount");


    function filterTable() {

        const selectedStatus =
            statusFilter.value;

        const from =
            fromDate.value;

        const to =
            toDate.value;

        const rows =
            tableBody.querySelectorAll("tr[data-status]");

        let visibleCount = 0;

        rows.forEach(function (row) {

            const rowStatus =
                row.dataset.status;

            const rowDate =
                row.dataset.date;

            let show = true;


            /* Status filter */

            if (
                selectedStatus !== "" &&
                rowStatus !== selectedStatus
            ) {

                show = false;

            }


            /* From date */

            if (
                from !== "" &&
                rowDate < from
            ) {

                show = false;

            }


            /* To date */

            if (
                to !== "" &&
                rowDate > to
            ) {

                show = false;

            }


            row.style.display =
                show ? "" : "none";


            if (show) {

                visibleCount++;

            }

        });


        if (visibleCount === 0) {

            entryCount.textContent =
                "Showing 0 of 0 entries";

        } else {

            entryCount.textContent =
                "Showing 1 to " +
                visibleCount +
                " of " +
                visibleCount +
                " entries";

        }

    }


    filterBtn.addEventListener(
        "click",
        filterTable
    );


    resetBtn.addEventListener(
        "click",
        function () {

            statusFilter.value = "";

            fromDate.value = "";

            toDate.value = "";

            filterTable();

        }
    );


    /*
        Export currently visible rows
        as an Excel-compatible CSV file.
    */

    exportBtn.addEventListener(
        "click",
        function () {

            const table =
                document.getElementById("historyTable");

            const rows =
                table.querySelectorAll("tr");

            let csv = "";


            rows.forEach(function (row) {

                if (
                    row.style.display === "none"
                ) {

                    return;

                }


                const cells =
                    row.querySelectorAll("th, td");

                const values = [];


                cells.forEach(function (cell) {

                    let value =
                        cell.innerText
                            .replace(/"/g, '""')
                            .replace(/\n/g, " ")
                            .trim();

                    values.push('"' + value + '"');

                });


                csv +=
                    values.join(",") +
                    "\n";

            });


            const blob =
                new Blob(
                    [csv],
                    {
                        type:
                            "text/csv;charset=utf-8;"
                    }
                );


            const url =
                URL.createObjectURL(blob);

            const link =
                document.createElement("a");

            link.href = url;

            link.download =
                "NCC_Bank_Request_History.csv";

            document.body.appendChild(link);

            link.click();

            document.body.removeChild(link);

            URL.revokeObjectURL(url);

        }
    );

});

</script>

</body>
</html>