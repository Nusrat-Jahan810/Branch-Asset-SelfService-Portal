<?php
session_start();

require_once "connection.php";

/*
|--------------------------------------------------------------------------
| Check Login
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

/*
|--------------------------------------------------------------------------
| Check LAN Manager
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_type"]) ||
    $_SESSION["user_type"] !== "LAN Manager") {

    die("Unauthorized access.");
}


/*
|--------------------------------------------------------------------------
| Check Asset ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Invalid asset ID.");
}

$asset_id = (int) $_GET["id"];

$branch_id = (int) $_SESSION["branch_id"];

$full_name = $_SESSION["full_name"];


/*
|--------------------------------------------------------------------------
| Get Asset Details
|--------------------------------------------------------------------------
|
| IMPORTANT:
| The asset must belong to the logged-in LAN Manager's branch.
|
*/

$sql = "
    SELECT
        ba.asset_id,
        ba.asset_code,
        ba.category_id,
        ba.brand,
        ba.model,
        ba.serial_number,
        ba.purchase_date,
        ba.warranty,
        ba.branch_id,
        ba.status,
        ba.last_updated,

        ai.category_name,

        br.branch_name

    FROM branch_asset_portal_csv___asset_data ba

    LEFT JOIN asset_info ai
        ON ba.category_id = ai.category_id

    LEFT JOIN branch_record br
        ON ba.branch_id = br.branch_id

    WHERE ba.asset_id = ?
    AND ba.branch_id = ?

    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param(
    "ii",
    $asset_id,
    $branch_id
);

$stmt->execute();

$result = $stmt->get_result();


/*
|--------------------------------------------------------------------------
| Asset Not Found
|--------------------------------------------------------------------------
*/

if ($result->num_rows === 0) {

    $stmt->close();
    $conn->close();

    die("Asset not found or this asset does not belong to your branch.");
}


$asset = $result->fetch_assoc();

$stmt->close();


/*
|--------------------------------------------------------------------------
| Check Existing Pending Request
|--------------------------------------------------------------------------
|
| If this LAN Manager has already submitted a pending request
| for this asset, don't allow another request.
|
*/

$pending_request = false;

$request_sql = "
    SELECT request_id
    FROM request_record
    WHERE asset_id = ?
    AND requested_by = ?
    AND branch_id = ?
    AND status = 'Pending'
    LIMIT 1
";

$request_stmt = $conn->prepare($request_sql);

if ($request_stmt) {

    $request_stmt->bind_param(
        "iii",
        $asset_id,
        $_SESSION["user_id"],
        $branch_id
    );

    $request_stmt->execute();

    $request_result = $request_stmt->get_result();

    if ($request_result->num_rows > 0) {
        $pending_request = true;
    }

    $request_stmt->close();
}

$conn->close();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        Asset Details | LAN Manager | NCC Bank
    </title>

    <link rel="stylesheet"
          href="lan_manager_asset_details.css">

</head>


<body>

<div class="app-shell">


    <!-- =========================================================
         SIDEBAR
         ========================================================= -->

    <aside class="sidebar">


        <div class="brand">

            <div class="bank-name">
                NCC Bank
            </div>

            <div class="portal-name">
                Branch Asset Portal
            </div>

        </div>


        <div class="user-info">

            <div class="welcome">
                Welcome,
            </div>

            <div class="user-name">
                <?= htmlspecialchars($full_name) ?>
            </div>

            <div class="user-role">
                LAN Manager
            </div>

        </div>


        <nav>


            <a class="nav-item"
               href="lan_manager_dashboard.php">

                <span class="ic">&#128202;</span>

                Dashboard

            </a>


            <a class="nav-item active"
               href="lan_manager_assets.php">

                <span class="ic">&#128187;</span>

                My Assets

            </a>


            <a class="nav-item"
               href="lan_manager_request_history.php">

                <span class="ic">&#128196;</span>

                Request History

            </a>


            <a class="nav-item"
               href="login.html">

                <span class="ic">&#8618;</span>

                Logout

            </a>


        </nav>

    </aside>


    <!-- =========================================================
         MAIN
         ========================================================= -->

    <main class="main">


        <!-- TOPBAR -->

        <header class="topbar">


            <div class="topbar-left">

                <h2>
                    Asset Details
                </h2>

            </div>


            <div class="topbar-right">

                <span id="todayDate">
                    Date
                </span>

            </div>


        </header>


        <!-- CONTENT -->

        <section class="content">


            <!-- BACK LINK -->

            <a class="back-link"
               href="lan_manager_assets.php">

                ← Back to My Assets

            </a>


            <!-- ASSET HEADER -->

            <div class="asset-header">


                <div>

                    <div class="asset-code">
                        <?= htmlspecialchars(
                            $asset["asset_code"]
                        ) ?>
                    </div>

                    <h3>

                        <?= htmlspecialchars(
                            $asset["category_name"]
                            ?? "Unknown Category"
                        ) ?>

                    </h3>

                    <p>

                        <?= htmlspecialchars(
                            $asset["brand"] ?? ""
                        ) ?>

                        <?= htmlspecialchars(
                            $asset["model"] ?? ""
                        ) ?>

                    </p>

                </div>


                <div>

                    <?php

                    $status =
                        $asset["status"] ?? "Unknown";

                    $status_class =
                        "status-default";

                    if ($status === "Available") {

                        $status_class =
                            "status-available";

                    } elseif ($status === "Assigned") {

                        $status_class =
                            "status-assigned";

                    } elseif ($status === "Returned") {

                        $status_class =
                            "status-returned";

                    }

                    ?>

                    <span class="status-badge <?= $status_class ?>">

                        <?= htmlspecialchars($status) ?>

                    </span>

                </div>


            </div>


            <!-- ASSET INFORMATION -->

            <div class="panel">


                <div class="panel-header">

                    <h3>
                        Asset Information
                    </h3>

                </div>


                <div class="details-grid">


                    <div class="detail-item">

                        <span class="detail-label">
                            Asset ID
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["asset_id"]
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Asset Code
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["asset_code"]
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Category
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["category_name"]
                                ?? "N/A"
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Brand
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["brand"]
                                ?? "N/A"
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Model
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["model"]
                                ?? "N/A"
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Serial Number
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["serial_number"]
                                ?? "N/A"
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Purchase Date
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["purchase_date"]
                                ?? "N/A"
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Warranty
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["warranty"]
                                ?? "N/A"
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Branch
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["branch_name"]
                                ?? "N/A"
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Branch ID
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["branch_id"]
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Current Status
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["status"]
                                ?? "N/A"
                            ) ?>

                        </span>

                    </div>


                    <div class="detail-item">

                        <span class="detail-label">
                            Last Updated
                        </span>

                        <span class="detail-value">

                            <?= htmlspecialchars(
                                $asset["last_updated"]
                                ?? "N/A"
                            ) ?>

                        </span>

                    </div>


                </div>

            </div>


            <!-- RETURN REQUEST -->

            <div class="panel request-panel">


                <div class="panel-header">

                    <h3>
                        Return Request
                    </h3>

                </div>


                <?php if ($pending_request): ?>


                    <div class="pending-message">

                        <strong>
                            Return request already submitted
                        </strong>

                        <p>
                            A pending return request already
                            exists for this asset. Please wait
                            for the Branch Manager to review it.
                        </p>

                    </div>


                <?php else: ?>


                    <div class="request-content">

                        <p>

                            If this asset needs to be returned,
                            submit a request to your Branch Manager.

                        </p>


                        <a
                            class="btn-request"
                            href="lan_manager_return_request.php?id=<?= urlencode($asset["asset_id"]) ?>"
                        >

                            Request Return

                        </a>

                    </div>


                <?php endif; ?>


            </div>


        </section>


        <!-- FOOTER -->

        <footer class="foot">

            2024 NCC Bank PLC. All rights reserved.

        </footer>


    </main>

</div>


<script src="lan_manager_asset_details.js"></script>

</body>

</html>