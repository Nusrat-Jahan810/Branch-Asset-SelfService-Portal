<?php
session_start();

require_once "connection.php";

/* =========================
   LAN MANAGER AUTHENTICATION
   ========================= */
if (!isset($_SESSION["user_id"]) || $_SESSION["user_type"] !== "LAN Manager") {
    header("Location: login.html");
    exit;
}

$user_id   = (int) $_SESSION["user_id"];
$branch_id = (int) $_SESSION["branch_id"];
$full_name = $_SESSION["full_name"] ?? "LAN Manager";


/* =========================
   GET BRANCH NAME
   ========================= */
$branch_name = "N/A";

$branch_sql = "
    SELECT branch_name
    FROM branch_record
    WHERE branch_id = ?
    LIMIT 1
";

$branch_stmt = $conn->prepare($branch_sql);
$branch_stmt->bind_param("i", $branch_id);
$branch_stmt->execute();

$branch_result = $branch_stmt->get_result();

if ($branch_row = $branch_result->fetch_assoc()) {
    $branch_name = $branch_row["branch_name"];
}

$branch_stmt->close();


/* =========================
   GET REQUEST HISTORY
   =========================
   Only requests submitted by
   the currently logged-in LAN Manager
   ========================= */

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
        ba.serial_number,

        ai.category_name,

        approver.full_name AS approver_name

    FROM request_record rr

    LEFT JOIN branch_asset_portal_csv___asset_data ba
        ON rr.asset_id = ba.asset_id

    LEFT JOIN asset_info ai
        ON ba.category_id = ai.category_id

    LEFT JOIN users approver
        ON rr.approved_by = approver.user_id

    WHERE rr.requested_by = ?
      AND rr.branch_id = ?

    ORDER BY rr.request_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $branch_id);
$stmt->execute();

$result = $stmt->get_result();

$requests = [];

while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}

$stmt->close();


/* =========================
   COUNT REQUESTS
   ========================= */

$total_requests = count($requests);

$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;

foreach ($requests as $request) {

    if ($request["status"] === "Pending") {
        $pending_count++;
    }

    if ($request["status"] === "Approved") {
        $approved_count++;
    }

    if ($request["status"] === "Rejected") {
        $rejected_count++;
    }
?>

<?php
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Request History | LAN Manager</title>

    <link
        rel="stylesheet"
        href="lan_manager_request_history.css"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

</head>


<body>

<div class="page-wrapper">


    <!-- =========================
         SIDEBAR
         ========================= -->

    <aside class="sidebar">

        <div class="logo-section">

            <div class="logo-circle">
                NCC
            </div>

            <div>

                <h2>NCC Bank</h2>

                <p>
                    With You. Always.
                </p>

            </div>

        </div>


        <div class="user-section">

            <div class="user-icon">
                👤
            </div>

            <div>

                <strong>
                    <?php echo htmlspecialchars($full_name); ?>
                </strong>

                <span>
                    LAN Manager
                </span>

            </div>

        </div>


        <nav class="sidebar-nav">

            <a
                href="lan_manager_dashboard.php"
                class="nav-item"
            >
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>


            <a
                href="lan_manager_assets.php"
                class="nav-item"
            >
                <span class="nav-icon">💻</span>
                My Assets
            </a>


            <a
                href="lan_manager_request_history.php"
                class="nav-item active"
            >
                <span class="nav-icon">📋</span>
                Request History
            </a>

        </nav>


        <div class="sidebar-bottom">

            <a
                href="login.html"
                class="logout"
            >
                <span>↪</span>
                Logout
            </a>

        </div>

    </aside>



    <!-- =========================
         MAIN CONTENT
         ========================= -->

    <main class="main-content">


        <header class="topbar">

            <div>

                <h1>
                    Request History
                </h1>

                <p>
                    View your submitted asset return requests
                </p>

            </div>


            <div
                class="date-display"
                id="currentDate"
            ></div>

        </header>



        <section class="content">


            <!-- =========================
                 PAGE INFO
                 ========================= -->

            <div class="page-info">

                <div>

                    <h2>
                        <?php echo htmlspecialchars($branch_name); ?>
                    </h2>

                    <p>
                        Return requests submitted by
                        <?php echo htmlspecialchars($full_name); ?>
                    </p>

                </div>


                <a
                    href="lan_manager_assets.php"
                    class="new-request-btn"
                >
                    + New Return Request
                </a>

            </div>



            <!-- =========================
                 SUMMARY CARDS
                 ========================= -->

            <div class="summary-grid">


                <div class="summary-card">

                    <div class="summary-icon">
                        📋
                    </div>

                    <div>

                        <span>
                            Total Requests
                        </span>

                        <strong>
                            <?php echo $total_requests; ?>
                        </strong>

                    </div>

                </div>



                <div class="summary-card pending-card">

                    <div class="summary-icon">
                        ⏳
                    </div>

                    <div>

                        <span>
                            Pending
                        </span>

                        <strong>
                            <?php echo $pending_count; ?>
                        </strong>

                    </div>

                </div>



                <div class="summary-card approved-card">

                    <div class="summary-icon">
                        ✓
                    </div>

                    <div>

                        <span>
                            Approved
                        </span>

                        <strong>
                            <?php echo $approved_count; ?>
                        </strong>

                    </div>

                </div>



                <div class="summary-card rejected-card">

                    <div class="summary-icon">
                        ✕
                    </div>

                    <div>

                        <span>
                            Rejected
                        </span>

                        <strong>
                            <?php echo $rejected_count; ?>
                        </strong>

                    </div>

                </div>

            </div>



            <!-- =========================
                 REQUEST TABLE
                 ========================= -->

            <div class="table-card">


                <div class="table-header">

                    <div>

                        <h2>
                            Submitted Requests
                        </h2>

                        <p>
                            Your complete return request history
                        </p>

                    </div>


                    <div class="filter-area">

                        <select id="statusFilter">

                            <option value="all">
                                All Status
                            </option>

                            <option value="Pending">
                                Pending
                            </option>

                            <option value="Approved">
                                Approved
                            </option>

                            <option value="Rejected">
                                Rejected
                            </option>

                        </select>

                    </div>

                </div>



                <?php if (empty($requests)): ?>

                    <!-- EMPTY STATE -->

                    <div class="empty-state">

                        <div class="empty-icon">
                            📋
                        </div>

                        <h3>
                            No Requests Found
                        </h3>

                        <p>
                            You have not submitted any asset return requests yet.
                        </p>

                        <a
                            href="lan_manager_assets.php"
                            class="new-request-btn"
                        >
                            View My Assets
                        </a>

                    </div>


                <?php else: ?>


                    <div class="table-wrapper">

                        <table id="requestTable">

                            <thead>

                                <tr>

                                    <th>
                                        Request ID
                                    </th>

                                    <th>
                                        Asset
                                    </th>

                                    <th>
                                        Category
                                    </th>

                                    <th>
                                        Reason
                                    </th>

                                    <th>
                                        Request Date
                                    </th>

                                    <th>
                                        Status
                                    </th>

                                    <th>
                                        Decision
                                    </th>

                                    <th>
                                        Details
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                            <?php foreach ($requests as $request): ?>

                                <tr
                                    data-status="<?php echo htmlspecialchars($request["status"]); ?>"
                                >


                                    <!-- Request ID -->

                                    <td>

                                        <span class="request-id">

                                            #<?php
                                            echo htmlspecialchars(
                                                $request["request_id"]
                                            );
                                            ?>

                                        </span>

                                    </td>



                                    <!-- Asset -->

                                    <td>

                                        <div class="asset-cell">

                                            <strong>
                                                <?php
                                                echo htmlspecialchars(
                                                    $request["asset_code"]
                                                );
                                                ?>
                                            </strong>

                                            <span>

                                                <?php
                                                echo htmlspecialchars(
                                                    $request["brand"] .
                                                    " " .
                                                    $request["model"]
                                                );
                                                ?>

                                            </span>

                                        </div>

                                    </td>



                                    <!-- Category -->

                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $request["category_name"] ?? "N/A"
                                        );
                                        ?>

                                    </td>



                                    <!-- Reason -->

                                    <td>

                                        <?php
                                        echo htmlspecialchars(
                                            $request["reason"]
                                        );
                                        ?>

                                    </td>



                                    <!-- Request Date -->

                                    <td>

                                        <span class="date-text">

                                            <?php
                                            echo htmlspecialchars(
                                                $request["request_date"]
                                            );
                                            ?>

                                        </span>

                                    </td>



                                    <!-- Status -->

                                    <td>

                                        <?php

                                        $status_class = "pending";

                                        if ($request["status"] === "Approved") {
                                            $status_class = "approved";
                                        }

                                        if ($request["status"] === "Rejected") {
                                            $status_class = "rejected";
                                        }

                                        ?>

                                        <span
                                            class="status-badge <?php echo $status_class; ?>"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $request["status"]
                                            );
                                            ?>

                                        </span>

                                    </td>



                                    <!-- Decision -->

                                    <td>

                                        <?php if ($request["status"] === "Pending"): ?>

                                            <span class="waiting-text">
                                                Waiting for review
                                            </span>

                                        <?php else: ?>

                                            <div class="decision-info">

                                                <?php if (!empty($request["approver_name"])): ?>

                                                    <span>
                                                        By:
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $request["approver_name"]
                                                        );
                                                        ?>
                                                    </span>

                                                <?php endif; ?>


                                                <?php if (!empty($request["decision_date"])): ?>

                                                    <small>
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $request["decision_date"]
                                                        );
                                                        ?>
                                                    </small>

                                                <?php endif; ?>

                                            </div>

                                        <?php endif; ?>

                                    </td>



                                    <!-- Details -->

                                    <td>

                                        <button
                                            type="button"
                                            class="view-btn"
                                            onclick="showRequestDetails(
                                                <?php echo htmlspecialchars(json_encode($request)); ?>
                                            )"
                                        >
                                            View
                                        </button>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>



<!-- =========================
     DETAILS MODAL
     ========================= -->

<div
    class="modal-overlay"
    id="detailsModal"
>

    <div class="modal">


        <div class="modal-header">

            <div>

                <h2>
                    Request Details
                </h2>

                <p id="modalRequestId"></p>

            </div>

            <button
                type="button"
                class="close-btn"
                onclick="closeModal()"
            >
                ×
            </button>

        </div>



        <div class="modal-body">


            <div class="modal-status">

                <span>
                    Status
                </span>

                <strong id="modalStatus">
                </strong>

            </div>



            <div class="detail-grid">


                <div class="detail-item">

                    <label>
                        Asset Code
                    </label>

                    <strong id="modalAssetCode">
                    </strong>

                </div>


                <div class="detail-item">

                    <label>
                        Category
                    </label>

                    <strong id="modalCategory">
                    </strong>

                </div>


                <div class="detail-item">

                    <label>
                        Brand / Model
                    </label>

                    <strong id="modalBrandModel">
                    </strong>

                </div>


                <div class="detail-item">

                    <label>
                        Serial Number
                    </label>

                    <strong id="modalSerial">
                    </strong>

                </div>


                <div class="detail-item">

                    <label>
                        Reason
                    </label>

                    <strong id="modalReason">
                    </strong>

                </div>


                <div class="detail-item">

                    <label>
                        Request Date
                    </label>

                    <strong id="modalRequestDate">
                    </strong>

                </div>

            </div>



            <div class="remarks-box">

                <label>
                    Your Remarks
                </label>

                <p id="modalRemarks">
                </p>

            </div>



            <div
                class="manager-box"
                id="managerBox"
            >

                <label>
                    Branch Manager Remarks
                </label>

                <p id="modalManagerRemarks">
                </p>

            </div>



            <div
                class="decision-box"
                id="decisionBox"
            >

                <div>

                    <label>
                        Decision By
                    </label>

                    <p id="modalApprover">
                    </p>

                </div>


                <div>

                    <label>
                        Decision Date
                    </label>

                    <p id="modalDecisionDate">
                    </p>

                </div>

            </div>


        </div>


        <div class="modal-footer">

            <button
                type="button"
                class="btn-close"
                onclick="closeModal()"
            >
                Close
            </button>

        </div>

    </div>

</div>



<script src="lan_manager_request_history.js"></script>

</body>

</html>