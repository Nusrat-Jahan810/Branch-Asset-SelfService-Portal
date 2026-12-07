<?php

session_start();

require_once "connection.php";

/* =========================================================
   ICT ADMIN AUTHENTICATION
   ========================================================= */

if (
    !isset($_SESSION["user_type"]) ||
    $_SESSION["user_type"] !== "ICT Admin"
) {
    die("Unauthorized access.");
}

/* =========================================================
   GET REQUEST ID
   ========================================================= */

$request_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($request_id <= 0) {
    die("Invalid request ID.");
}

/* =========================================================
   GET REQUEST DETAILS
   ========================================================= */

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

        u.full_name AS requester_name,

        manager.full_name AS manager_name

    FROM request_record rr

    LEFT JOIN branch_asset_portal_csv___asset_data a
        ON rr.asset_id = a.asset_id

    LEFT JOIN asset_info ai
        ON a.category_id = ai.category_id

    LEFT JOIN branch_record br
        ON rr.branch_id = br.branch_id

    LEFT JOIN users u
        ON rr.requested_by = u.user_id

    LEFT JOIN users manager
        ON rr.approved_by = manager.user_id

    WHERE rr.request_id = ?

    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $request_id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Return request not found.");
}

$request = $result->fetch_assoc();

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Review Return Request | ICT Admin</title>

    <link rel="stylesheet" href="return_review_byAdmin.css">

</head>

<body>

<div class="app-shell">

    <!-- =====================================================
         TOP BAR
         ===================================================== -->

    <div class="topbar">

        <div class="logo-area">

            <div class="logo-icon"></div>

            <div class="bank-name">
                <strong>NCC Bank</strong>
                <span>With You. Always.</span>
            </div>

        </div>

        <div class="right">

            <span>
                <?php echo htmlspecialchars($_SESSION["full_name"] ?? "ICT Administrator"); ?>
            </span>

            <div class="avatar">
                &#128100;
            </div>

        </div>

    </div>


    <!-- =====================================================
         LAYOUT
         ===================================================== -->

    <div class="layout">


        <!-- =================================================
             SIDEBAR
             ================================================= -->

        <div class="sidebar">

            <a class="nav-item" href="admin_dashboard.html">
                <span class="nav-icon">&#127968;</span>
                Dashboard
            </a>

            <a class="nav-item" href="manage_assets.html">
                <span class="nav-icon">&#128203;</span>
                Manage Assets
            </a>

            

            <a class="nav-item active" href="admin_return_requests.php">
                <span class="nav-icon">&#8617;</span>
                Return Requests
            </a>

            <a class="nav-item" href="reports.php">
                <span class="nav-icon">&#128202;</span>
                Reports
            </a>

            <a class="nav-item" href="login.html">
                <span class="nav-icon">&#8594;</span>
                Logout
            </a>

        </div>


        <!-- =================================================
             MAIN CONTENT
             ================================================= -->

        <div class="main-content">

            <div class="page-heading">

                <div>

                    <a href="admin_return_requests.php" class="back-link">
                        &#8592; Back to Return Requests
                    </a>

                    <h1 class="page-title">
                        Review Return Request
                    </h1>

                    <p class="page-subtitle">
                        Review the return request approved by the Branch Manager.
                    </p>

                </div>

                <div class="request-status
                    <?php echo strtolower(htmlspecialchars($request["status"])); ?>">

                    <?php echo htmlspecialchars($request["status"]); ?>

                </div>

            </div>


            <!-- =================================================
                 REQUEST INFORMATION
                 ================================================= -->

            <div class="panel">

                <div class="panel-title">
                    Return Request Information
                </div>

                <div class="info-grid">

                    <div class="info-item">

                        <span class="label">
                            Request ID
                        </span>

                        <span class="value">
                            #<?php echo htmlspecialchars($request["request_id"]); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Request Date
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["request_date"]); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Requested By
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["requester_name"] ?? "Unknown"); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Branch
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["branch_name"] ?? "Unknown"); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Reason
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["reason"] ?? "-"); ?>
                        </span>

                    </div>


                    <div class="info-item full-width">

                        <span class="label">
                            Remarks
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["remarks"] ?? "-"); ?>
                        </span>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 ASSET INFORMATION
                 ================================================= -->

            <div class="panel">

                <div class="panel-title">
                    Asset Information
                </div>

                <div class="info-grid">

                    <div class="info-item">

                        <span class="label">
                            Asset Code
                        </span>

                        <span class="value highlight">
                            <?php echo htmlspecialchars($request["asset_code"] ?? "-"); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Asset Category
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["category_name"] ?? "-"); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Brand
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["brand"] ?? "-"); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Model
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["model"] ?? "-"); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Serial Number
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["serial_number"] ?? "-"); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Purchase Date
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["purchase_date"] ?? "-"); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Warranty
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["warranty"] ?? "-"); ?>
                        </span>

                    </div>


                    <div class="info-item">

                        <span class="label">
                            Current Asset Status
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["asset_status"] ?? "-"); ?>
                        </span>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 BRANCH MANAGER DECISION
                 ================================================= -->

            <div class="panel">

                <div class="panel-title">
                    Branch Manager Approval
                </div>

                <div class="approval-box">

                    <div class="approval-row">

                        <span class="label">
                            Decision
                        </span>

                        <span class="approved-label">
                            Approved
                        </span>

                    </div>


                    <div class="approval-row">

                        <span class="label">
                            Approved By
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["manager_name"] ?? "Branch Manager"); ?>
                        </span>

                    </div>


                    <div class="approval-row">

                        <span class="label">
                            Decision Date
                        </span>

                        <span class="value">
                            <?php echo htmlspecialchars($request["decision_date"] ?? "-"); ?>
                        </span>

                    </div>


                    <?php if (!empty($request["manager_remarks"])): ?>

                    <div class="manager-remarks">

                        <span class="label">
                            Manager Remarks
                        </span>

                        <p>
                            <?php echo htmlspecialchars($request["manager_remarks"]); ?>
                        </p>

                    </div>

                    <?php endif; ?>

                </div>

            </div>


            <!-- =================================================
                 ICT ADMIN ACTION
                 ================================================= -->

            <div class="panel admin-action-panel">

                <div class="panel-title">
                    ICT Admin Action
                </div>


                <?php if ($request["status"] === "Approved"): ?>

                    <p class="action-description">

                        The Branch Manager has approved this return request.
                        By approving it, the asset will be processed as returned
                        and removed from the branch's active asset records.

                    </p>


                    <div class="action-buttons">

                        <button
                            type="button"
                            class="approve-btn"
                            onclick="approveReturn(<?php echo (int)$request["request_id"]; ?>)"
                        >
                            &#10003; Approve Return
                        </button>


                        <a
                            href="admin_return_requests.php"
                            class="cancel-btn"
                        >
                            Cancel
                        </a>

                    </div>


                <?php else: ?>

                    <div class="processed-message">

                        This request has already been processed.

                    </div>

                    <a
                        href="admin_return_requests.php"
                        class="back-btn"
                    >
                        Back to Return Requests
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>


<script src="return_review_byAdmin.js"></script>

</body>

</html>