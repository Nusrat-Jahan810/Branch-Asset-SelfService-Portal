<?php

session_start();

require_once "connection.php";

/* =========================
   ICT ADMIN AUTHENTICATION
   ========================= */

if (
    !isset($_SESSION["user_type"]) ||
    $_SESSION["user_type"] !== "ICT Admin"
) {
    die("Unauthorized access.");
}

$adminName = $_SESSION["full_name"] ?? "ICT Admin";


/* =========================
   GET RETURN REQUESTS
   ========================= */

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
        rr.approved_by,
        rr.decision_date,
        rr.manager_remarks,

        a.asset_code,
        a.brand,
        a.model,
        a.serial_number,
        a.purchase_date,
        a.warranty,
        a.status AS asset_status,

        ai.category_name,

        br.branch_name,

        u.full_name AS requested_by_name

    FROM request_record rr

    LEFT JOIN branch_asset_portal_csv___asset_data a
        ON rr.asset_id = a.asset_id

    LEFT JOIN asset_info ai
        ON a.category_id = ai.category_id

    LEFT JOIN branch_record br
        ON rr.branch_id = br.branch_id

    LEFT JOIN users u
        ON rr.requested_by = u.user_id

    WHERE rr.status = 'Approved'

    ORDER BY rr.request_id DESC
";

$result = $conn->query($sql);

if (!$result) {
    die("Database error: " . $conn->error);
}

$returnRequests = [];

while ($row = $result->fetch_assoc()) {
    $returnRequests[] = $row;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>Return Requests | ICT Admin</title>

<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="admin_return_requests.css">

</head>

<body>

<div class="app-shell">


    <!-- =========================
         TOP BAR
    ========================== -->

    <div class="topbar">

        <div class="logo-icon"></div>

        <div class="right">

            <span>
                <?php echo htmlspecialchars($adminName); ?>
            </span>

            <div class="avatar">
                &#128100;
            </div>

        </div>

    </div>



    <div class="layout">


        <!-- =========================
             SIDEBAR
        ========================== -->

        <div class="sidebar">

            <a
                class="nav-item"
                href="admin_dashboard.html"
            >
                <span class="nav-icon">&#127968;</span>
                Dashboard
            </a>


            <a
                class="nav-item"
                href="manage_assets.php"
            >
                <span class="nav-icon">&#128203;</span>
                Manage Assets
            </a>


            


            


            <a
                class="nav-item active"
                href="admin_return_requests.php"
            >
                <span class="nav-icon">&#8617;</span>
                Return Requests
            </a>


            <a
                class="nav-item"
                href="reports.php"
            >
                <span class="nav-icon">&#128202;</span>
                Reports
            </a>


            <a
                class="nav-item"
                href="login.html"
            >
                <span class="nav-icon">&#8594;</span>
                Logout
            </a>

        </div>



        <!-- =========================
             MAIN CONTENT
        ========================== -->

        <div class="main-content">


            <div class="page-heading">

                <div>

                    <h1 class="page-title">
                        Return Requests
                    </h1>

                    <p class="page-subtitle">
                        Review return requests approved by Branch Managers.
                    </p>

                </div>

            </div>



            <!-- =========================
                 SUMMARY
            ========================== -->

            <div class="summary-card">

                <div class="summary-icon">
                    &#8617;
                </div>

                <div>

                    <div class="summary-label">
                        Awaiting ICT Admin Approval
                    </div>

                    <div class="summary-value">
                        <?php echo count($returnRequests); ?>
                    </div>

                </div>

            </div>



            <!-- =========================
                 REQUEST TABLE
            ========================== -->

            <div class="panel">

                <div class="panel-header">

                    <div>

                        <h3 class="panel-title">
                            Return Requests
                        </h3>

                        <p class="panel-description">
                            These requests have been approved by the respective Branch Manager and are waiting for ICT Admin action.
                        </p>

                    </div>

                </div>



                <div class="table-wrap">

                    <table class="data-table">

                        <thead>

                            <tr>

                                <th>Request ID</th>

                                <th>Branch</th>

                                <th>Asset Code</th>

                                <th>Asset</th>

                                <th>Requested By</th>

                                <th>Request Date</th>

                                <th>Status</th>

                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php if (count($returnRequests) === 0): ?>

                            <tr>

                                <td
                                    colspan="8"
                                    class="empty-state"
                                >
                                    No return requests are currently awaiting ICT Admin approval.
                                </td>

                            </tr>

                        <?php else: ?>


                            <?php foreach ($returnRequests as $request): ?>

                                <tr>


                                    <td>

                                        <strong>
                                            #<?php echo htmlspecialchars($request["request_id"]); ?>
                                        </strong>

                                    </td>


                                    <td>

                                        <?php echo htmlspecialchars(
                                            $request["branch_name"] ?? "Unknown Branch"
                                        ); ?>

                                    </td>


                                    <td>

                                        <strong>
                                            <?php echo htmlspecialchars(
                                                $request["asset_code"] ?? "N/A"
                                            ); ?>
                                        </strong>

                                    </td>


                                    <td>

                                        <div class="asset-name">

                                            <?php echo htmlspecialchars(
                                                $request["category_name"] ?? "Unknown"
                                            ); ?>

                                        </div>

                                        <div class="asset-model">

                                            <?php echo htmlspecialchars(
                                                ($request["brand"] ?? "") . " " .
                                                ($request["model"] ?? "")
                                            ); ?>

                                        </div>

                                    </td>


                                    <td>

                                        <?php echo htmlspecialchars(
                                            $request["requested_by_name"] ?? "Unknown User"
                                        ); ?>

                                    </td>


                                    <td>

                                        <?php echo htmlspecialchars(
                                            $request["request_date"] ?? ""
                                        ); ?>

                                    </td>


                                    <td>

                                        <span class="status-badge approved">

                                            Approved

                                        </span>

                                    </td>


                                    <td>

                                        <a
                                            class="review-btn"
                                            href="return_review_byAdmin.php?id=<?php echo urlencode($request["request_id"]); ?>"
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

    </div>

</div>

</body>

</html>