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
| Check LAN Manager
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_type"]) ||
    $_SESSION["user_type"] !== "LAN Manager") {

    die("Unauthorized access.");
}

$user_id = (int) $_SESSION["user_id"];
$branch_id = (int) $_SESSION["branch_id"];
$full_name = $_SESSION["full_name"];

/*
|--------------------------------------------------------------------------
| Get branch name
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
| Asset statistics for this branch
|--------------------------------------------------------------------------
*/

$total_assets = 0;
$available_assets = 0;
$pending_requests = 0;

/* Total assets */

$sql = "
    SELECT COUNT(*) AS total
    FROM branch_asset_portal_csv___asset_data
    WHERE branch_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $branch_id);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();

$total_assets = (int) $row["total"];

$stmt->close();


/* Available assets */

$sql = "
    SELECT COUNT(*) AS total
    FROM branch_asset_portal_csv___asset_data
    WHERE branch_id = ?
    AND status = 'Available'
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $branch_id);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();

$available_assets = (int) $row["total"];

$stmt->close();


/* Pending return requests */

$sql = "
    SELECT COUNT(*) AS total
    FROM request_record
    WHERE branch_id = ?
    AND requested_by = ?
    AND status = 'Pending'
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $branch_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();

$pending_requests = (int) $row["total"];

$stmt->close();

$conn->close();
?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>LAN Manager Dashboard | NCC Bank</title>

    <link rel="stylesheet"
          href="lan_manager_dashboard.css">

</head>


<body>

<div class="app-shell">


    <!-- SIDEBAR -->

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

            <a class="nav-item active"
               href="lan_manager_dashboard.php">

                <span class="ic">&#128202;</span>

                Dashboard

            </a>


            <a class="nav-item"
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


    <!-- MAIN -->

    <main class="main">


        <!-- TOPBAR -->

        <header class="topbar">

            <div class="topbar-left">

                <h2>
                    LAN Manager Dashboard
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


            <!-- WELCOME -->

            <div class="welcome-banner">

                <div>

                    <h3>
                        Welcome back,
                        <?= htmlspecialchars($full_name) ?>
                    </h3>

                    <p>
                        Manage and review assets for
                        <?= htmlspecialchars($branch_name) ?>.
                    </p>

                </div>

            </div>


            <!-- STAT CARDS -->

            <div class="stat-grid">


                <div class="stat-card">

                    <div class="stat-label">
                        Total Assets
                    </div>

                    <div class="stat-value">
                        <?= $total_assets ?>
                    </div>

                    <div class="stat-sub">
                        Assets in your branch
                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-label">
                        Available Assets
                    </div>

                    <div class="stat-value">
                        <?= $available_assets ?>
                    </div>

                    <div class="stat-sub">
                        Currently available
                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-label">
                        Pending Requests
                    </div>

                    <div class="stat-value">
                        <?= $pending_requests ?>
                    </div>

                    <div class="stat-sub">
                        Your return requests
                    </div>

                </div>


            </div>


            <!-- QUICK ACTIONS -->

            <div class="panel">

                <div class="panel-header">

                    <h3>
                        Quick Actions
                    </h3>

                </div>


                <div class="action-grid">


                    <a class="action-card"
                       href="lan_manager_assets.php">

                        <div class="action-icon">
                            &#128187;
                        </div>

                        <div>

                            <h4>
                                View My Assets
                            </h4>

                            <p>
                                View all assets assigned
                                to your branch.
                            </p>

                        </div>

                    </a>


                    <a class="action-card"
                       href="lan_manager_request_history.php">

                        <div class="action-icon">
                            &#128196;
                        </div>

                        <div>

                            <h4>
                                Request History
                            </h4>

                            <p>
                                View your submitted
                                return requests.
                            </p>

                        </div>

                    </a>


                </div>

            </div>


            <!-- INFORMATION -->

            <div class="info-box">

                <h3>
                    Return Request Process
                </h3>

                <p>
                    Select an asset from your branch,
                    review its details, and submit a
                    return request to the Branch Manager.
                </p>

                <p>
                    The Branch Manager will review your
                    request and either approve or reject it.
                </p>

            </div>


        </section>


        <footer class="foot">

            2024 NCC Bank PLC. All rights reserved.

        </footer>


    </main>

</div>


<script src="lan_manager_dashboard.js"></script>

</body>

</html>