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
| Get Logged-in LAN Manager Information
|--------------------------------------------------------------------------
*/

$user_id = (int) $_SESSION["user_id"];
$branch_id = (int) $_SESSION["branch_id"];
$full_name = $_SESSION["full_name"];


/*
|--------------------------------------------------------------------------
| Get Branch Name
|--------------------------------------------------------------------------
*/

$branch_name = "Unknown Branch";

$branch_sql = "
    SELECT branch_name
    FROM branch_record
    WHERE branch_id = ?
    LIMIT 1
";

$branch_stmt = $conn->prepare($branch_sql);

if ($branch_stmt) {

    $branch_stmt->bind_param("i", $branch_id);
    $branch_stmt->execute();

    $branch_result = $branch_stmt->get_result();

    if ($branch_result->num_rows > 0) {

        $branch_row = $branch_result->fetch_assoc();

        $branch_name = $branch_row["branch_name"];
    }

    $branch_stmt->close();
}


/*
|--------------------------------------------------------------------------
| Get Assets Belonging ONLY to Manager's Branch
|--------------------------------------------------------------------------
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
        ba.cost,
        ba.custodian,
        ba.purpose,
        ba.vendor,
        ba.operating_system,
        ba.monitor_sl,
        ba.remarks,

        ai.category_name

    FROM branch_asset_portal_csv___asset_data ba

    LEFT JOIN asset_info ai
        ON ba.category_id = ai.category_id

    WHERE ba.branch_id = ?

    ORDER BY ba.asset_id ASC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $branch_id);
$stmt->execute();

$result = $stmt->get_result();

$assets = [];

while ($row = $result->fetch_assoc()) {
    $assets[] = $row;
}

$stmt->close();

$conn->close();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>My Assets | LAN Manager | NCC Bank</title>

    <link rel="stylesheet"
          href="lan_manager_assets.css">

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
                    My Assets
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


            <!-- PAGE HEADER -->

            <div class="page-header">

                <div>

                    <h3>
                        Branch Assets
                    </h3>

                    <p>

                        Showing assets belonging to
                        <strong>
                            <?= htmlspecialchars($branch_name) ?>
                        </strong>

                    </p>

                </div>


                <div class="asset-count">

                    <span>
                        Total Assets
                    </span>

                    <strong>
                        <?= count($assets) ?>
                    </strong>

                </div>

            </div>


            <!-- ASSET TABLE -->

            <div class="panel">


                <div class="panel-header">

                    <h3>
                        Asset List
                    </h3>

                </div>


                <div class="table-wrapper">


                    <table class="asset-table">


                        <thead>

                            <tr>

                                <th>
                                    Asset ID
                                </th>

                                <th>
                                    Asset Code
                                </th>

                                <th>
                                    Category
                                </th>

                                <th>
                                    Brand
                                </th>

                                <th>
                                    Model
                                </th>

                                <th>
                                    Monitor SL
                                </th>

                                <th>
                                    Purchase Date
                                </th>

                                <th>
                                    Warranty
                                </th>

                                <th>
                                    Cost
                                </th>

                                 <th>
                                    Custodian
                                </th>

                                <th>
                                    Purpose
                                </th>

                                <th>
                                    Operating System
                                </th>

                                <th>
                                    Vendor
                                </th>

                                 <th>
                                    Monitor SL
                                </th>

                                <th>
                                    Remarks
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Action
                                </th>

                                

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (count($assets) === 0): ?>


                            <tr>

                                <td colspan="10"
                                    class="no-data">

                                    No assets found
                                    for your branch.

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach ($assets as $asset): ?>


                                <tr>


                                    <!-- Asset ID -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["asset_id"]
                                        ) ?>

                                    </td>


                                    <!-- Asset Code -->

                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $asset["asset_code"]
                                            ) ?>

                                        </strong>

                                    </td>


                                    <!-- Category -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["category_name"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>


                                    <!-- Brand -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["brand"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>


                                    <!-- Model -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["model"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>


                                    <!-- Serial -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["serial_number"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>


                                    <!-- Purchase Date -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["purchase_date"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>


                                    <!-- Warranty -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["warranty"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>
                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["cost"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>
                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["custodian"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["purpose"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>
                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["vendor"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>
                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["monitor_sl"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>
                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["remarks"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>
                                    <td>

                                        <?= htmlspecialchars(
                                            $asset["operating_system"]
                                            ?? "N/A"
                                        ) ?>

                                    </td>
                                    
                                    
                                    


                                    <!-- Status -->

                                    <td>


                                        <?php

                                        $status =
                                            $asset["status"]
                                            ?? "Unknown";


                                        $status_class =
                                            "status-default";


                                        if ($status === "Available") {

                                            $status_class =
                                                "status-available";

                                        }

                                        elseif ($status === "Assigned") {

                                            $status_class =
                                                "status-assigned";

                                        }

                                        elseif ($status === "Returned") {

                                            $status_class =
                                                "status-returned";

                                        }

                                        ?>


                                        <span
                                            class="status-badge <?= $status_class ?>"
                                        >

                                            <?= htmlspecialchars(
                                                $status
                                            ) ?>

                                        </span>


                                    </td>


                                    <!-- ACTION -->

                                    <td>


                                        <a
                                            class="btn-view"
                                            href="lan_manager_asset_details.php?id=<?= urlencode($asset["asset_id"]) ?>"
                                        >

                                            View Details

                                        </a>


                                    </td>


                                </tr>


                            <?php endforeach; ?>


                        <?php endif; ?>


                        </tbody>


                    </table>


                </div>


            </div>


        </section>


        <!-- FOOTER -->

        <footer class="foot">

            2024 NCC Bank PLC. All rights reserved.

        </footer>


    </main>

</div>


<script src="lan_manager_assets.js"></script>

</body>

</html>