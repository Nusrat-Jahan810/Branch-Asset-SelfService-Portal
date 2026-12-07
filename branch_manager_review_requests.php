<?php
session_start();

require_once "connection.php";

/*
|--------------------------------------------------------------------------
| Check login
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

/*
|--------------------------------------------------------------------------
| Check Branch Manager
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_type"]) ||
    $_SESSION["user_type"] !== "Branch Manager") {

    die("Unauthorized access.");
}

/*
|--------------------------------------------------------------------------
| Get logged-in manager's branch
|--------------------------------------------------------------------------
*/

$branch_id = (int) $_SESSION["branch_id"];

/*
|--------------------------------------------------------------------------
| Get ONLY pending requests for this branch
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        rr.request_id,
        rr.asset_id,
        rr.requested_by,
        rr.branch_id,
        rr.reason,
        rr.remarks,
        rr.request_date,
        rr.status,

        ba.asset_code,
        ba.brand,
        ba.model,

        ai.category_name,

        u.full_name AS requester_name

    FROM request_record rr

    LEFT JOIN branch_asset_portal_csv___asset_data ba
        ON rr.asset_id = ba.asset_id

    LEFT JOIN asset_info ai
        ON ba.category_id = ai.category_id

    LEFT JOIN users u
        ON rr.requested_by = u.user_id

    WHERE rr.branch_id = ?
    AND rr.status = 'Pending'

    ORDER BY rr.request_date DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $branch_id);
$stmt->execute();

$result = $stmt->get_result();

$requests = [];

while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Review Requests - NCC Bank</title>

    <link rel="stylesheet"
          href="branch_manager_review_requests.css">

</head>

<body>

<div class="app-shell">

    <!-- SIDEBAR -->

    <div class="sidebar">

        <div class="brand">

            <div class="welcome">
                Welcome,
            </div>

            <div class="role">
                Branch Manager
            </div>

        </div>


        <nav>

            <a class="nav-item"
               href="branch_manager_dashboard.html">

                <span class="ic">&#128202;</span>

                Dashboard

            </a>


            <a class="nav-item active"
               href="branch_manager_review_requests.php">

                <span class="ic">&#128203;</span>

                Review Requests

            </a>


            <a class="nav-item"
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


    <!-- MAIN -->

    <div class="main">

        <div class="topbar">

            <div class="left">

                <span class="hamburger"></span>

                <h2>Review Requests</h2>

            </div>

            <div class="right">

                <span class="date" id="todayDate">
                    Date
                </span>

            </div>

        </div>


        <div class="content">

            <div class="page-header">

                <div>

                    <h3>Pending Return Requests</h3>

                    <p>
                        Review and decide on return requests
                        from your branch.
                    </p>

                </div>

            </div>


            <!-- REQUEST COUNT -->

            <div class="request-summary">

                <div class="summary-label">
                    Pending Requests
                </div>

                <div class="summary-value">
                    <?= count($requests) ?>
                </div>

            </div>


            <!-- REQUEST TABLE -->

            <div class="panel">

                <div class="panel-header">

                    <h3>
                        Requests Awaiting Your Approval
                    </h3>

                </div>


                <div class="table-wrapper">

                    <table class="req-table">

                        <thead>

                            <tr>

                                <th>Request ID</th>

                                <th>Asset Code</th>

                                <th>Asset Name</th>

                                <th>Requested By</th>

                                <th>Request Date</th>

                                <th>Reason</th>

                                <th>Status</th>

                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php if (count($requests) === 0): ?>

                            <tr>

                                <td colspan="8"
                                    class="no-data">

                                    No pending requests found.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($requests as $request): ?>

                                <?php

                                $assetName =
                                    trim(
                                        ($request["category_name"] ?? "") .
                                        " - " .
                                        ($request["brand"] ?? "") .
                                        " " .
                                        ($request["model"] ?? "")
                                    );

                                ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars(
                                            $request["request_id"]
                                        ) ?>
                                    </td>


                                    <td>
                                        <?= htmlspecialchars(
                                            $request["asset_code"] ?? "N/A"
                                        ) ?>
                                    </td>


                                    <td>
                                        <?= htmlspecialchars(
                                            $assetName ?: "N/A"
                                        ) ?>
                                    </td>


                                    <td>
                                        <?= htmlspecialchars(
                                            $request["requester_name"]
                                            ?? "N/A"
                                        ) ?>
                                    </td>


                                    <td>
                                        <?= htmlspecialchars(
                                            $request["request_date"]
                                            ?? "N/A"
                                        ) ?>
                                    </td>


                                    <td>
                                        <?= htmlspecialchars(
                                            $request["reason"]
                                            ?? "N/A"
                                        ) ?>
                                    </td>


                                    <td>

                                        <span class="badge badge-pending">
                                            Pending
                                        </span>

                                    </td>


                                    <td>

                                        <a
                                            class="btn-view"
                                            href="branch_manager_review_request.html?id=<?= urlencode($request["request_id"]) ?>"
                                        >
                                            Review
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <footer class="foot">

            2024 NCC Bank PLC. All rights reserved.

        </footer>

    </div>

</div>


<script src="branch_manager_review_requests.js"></script>

</body>

</html>