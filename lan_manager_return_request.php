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

/* =========================
   VALIDATE ASSET ID
   ========================= */
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    die("Invalid asset ID.");
}

$asset_id = (int) $_GET["id"];

/* =========================
   GET ASSET DETAILS
   ========================= */
$sql = "
    SELECT
        ba.asset_id,
        ba.asset_code,
        ba.brand,
        ba.model,
        ba.serial_number,
        ba.purchase_date,
        ba.warranty,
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
$stmt->bind_param("ii", $asset_id, $branch_id);
$stmt->execute();

$result = $stmt->get_result();
$asset = $result->fetch_assoc();

$stmt->close();

if (!$asset) {
    die("Asset not found or this asset does not belong to your branch.");
}

/* =========================
   CHECK EXISTING PENDING REQUEST
   ========================= */
$check_sql = "
    SELECT request_id
    FROM request_record
    WHERE asset_id = ?
      AND branch_id = ?
      AND status = 'Pending'
    LIMIT 1
";

$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $asset_id, $branch_id);
$check_stmt->execute();

$check_result = $check_stmt->get_result();
$existing_request = $check_result->fetch_assoc();

$check_stmt->close();

/* =========================
   HANDLE FORM SUBMISSION
   ========================= */
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /* Prevent duplicate pending request */
    if ($existing_request) {

        $message = "A pending return request already exists for this asset.";
        $message_type = "error";

    } else {

        $reason  = trim($_POST["reason"] ?? "");
        $remarks = trim($_POST["remarks"] ?? "");

        /* Validate reason */
        $allowed_reasons = [
            "Not required anymore",
            "Asset malfunction",
            "Replacement needed",
            "Upgrade required",
            "Other"
        ];

        if (!in_array($reason, $allowed_reasons, true)) {

            $message = "Please select a valid reason.";
            $message_type = "error";

        } elseif ($remarks === "") {

            $message = "Please enter remarks.";
            $message_type = "error";

        } elseif (strlen($remarks) > 48) {

            $message = "Remarks cannot exceed 48 characters.";
            $message_type = "error";

        } else {

            /* =========================
               INSERT RETURN REQUEST
               ========================= */
            $insert_sql = "
                INSERT INTO request_record
                (
                    asset_id,
                    requested_by,
                    branch_id,
                    reason,
                    remarks,
                    request_date,
                    status,
                    approved_by,
                    decision_date,
                    manager_remarks
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    NOW(),
                    'Pending',
                    NULL,
                    NULL,
                    NULL
                )
            ";

            $insert_stmt = $conn->prepare($insert_sql);

            if (!$insert_stmt) {

                $message = "Database error: " . $conn->error;
                $message_type = "error";

            } else {

                $insert_stmt->bind_param(
                    "iiiss",
                    $asset_id,
                    $user_id,
                    $branch_id,
                    $reason,
                    $remarks
                );

                if ($insert_stmt->execute()) {

                    $insert_stmt->close();

                    /*
                     * Redirect after successful submission.
                     * This prevents duplicate form submission on refresh.
                     */
                    header(
                        "Location: lan_manager_asset_details.php?id=" .
                        $asset_id .
                        "&request=success"
                    );
                    exit;

                } else {

                    $message = "Failed to submit return request: " .
                               $insert_stmt->error;

                    $message_type = "error";

                    $insert_stmt->close();
                }
            }
        }
    }
}

/* =========================
   SUCCESS MESSAGE
   ========================= */
if (isset($_GET["request"]) && $_GET["request"] === "success") {
    $message = "Return request submitted successfully.";
    $message_type = "success";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Return Request | LAN Manager</title>

    <link rel="stylesheet" href="lan_manager_return_request.css">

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
            <div class="logo-circle">NCC</div>

            <div>
                <h2>NCC Bank</h2>
                <p>With You. Always.</p>
            </div>
        </div>

        <div class="user-section">
            <div class="user-icon">👤</div>

            <div>
                <strong>
                    <?php echo htmlspecialchars($_SESSION["full_name"]); ?>
                </strong>

                <span>LAN Manager</span>
            </div>
        </div>

        <nav class="sidebar-nav">

            <a href="lan_manager_dashboard.php" class="nav-item">
                <span class="nav-icon">🏠</span>
                Dashboard
            </a>

            <a href="lan_manager_assets.php" class="nav-item active">
                <span class="nav-icon">💻</span>
                My Assets
            </a>

            <a href="lan_manager_request_history.php" class="nav-item">
                <span class="nav-icon">📋</span>
                Request History
            </a>

        </nav>

        <div class="sidebar-bottom">

            <a href="login.html" class="logout">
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
                <h1>Return Asset</h1>

                <p>
                    Submit a return request to your Branch Manager
                </p>
            </div>

            <div class="date-display" id="currentDate"></div>

        </header>


        <section class="content">

            <!-- =========================
                 BREADCRUMB
                 ========================= -->
            <div class="breadcrumb">

                <a href="lan_manager_assets.php">
                    My Assets
                </a>

                <span>›</span>

                <a href="lan_manager_asset_details.php?id=<?php echo $asset_id; ?>">
                    Asset Details
                </a>

                <span>›</span>

                <strong>Return Request</strong>

            </div>


            <!-- =========================
                 MESSAGE
                 ========================= -->
            <?php if ($message !== ""): ?>

                <div class="message <?php echo $message_type; ?>">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php endif; ?>


            <div class="request-container">

                <!-- =========================
                     ASSET SUMMARY
                     ========================= -->
                <div class="asset-summary">

                    <div class="section-title">
                        <h2>Asset Information</h2>

                        <span class="status-badge">
                            <?php echo htmlspecialchars($asset["status"]); ?>
                        </span>
                    </div>


                    <div class="asset-grid">

                        <div class="info-box">
                            <label>Asset Code</label>
                            <strong>
                                <?php echo htmlspecialchars($asset["asset_code"]); ?>
                            </strong>
                        </div>

                        <div class="info-box">
                            <label>Asset ID</label>
                            <strong>
                                <?php echo htmlspecialchars($asset["asset_id"]); ?>
                            </strong>
                        </div>

                        <div class="info-box">
                            <label>Category</label>
                            <strong>
                                <?php echo htmlspecialchars($asset["category_name"] ?? "N/A"); ?>
                            </strong>
                        </div>

                        <div class="info-box">
                            <label>Brand</label>
                            <strong>
                                <?php echo htmlspecialchars($asset["brand"]); ?>
                            </strong>
                        </div>

                        <div class="info-box">
                            <label>Model</label>
                            <strong>
                                <?php echo htmlspecialchars($asset["model"]); ?>
                            </strong>
                        </div>

                        <div class="info-box">
                            <label>Serial Number</label>
                            <strong>
                                <?php echo htmlspecialchars($asset["serial_number"]); ?>
                            </strong>
                        </div>

                        <div class="info-box">
                            <label>Branch</label>
                            <strong>
                                <?php echo htmlspecialchars($asset["branch_name"] ?? "N/A"); ?>
                            </strong>
                        </div>

                    </div>

                </div>


                <!-- =========================
                     REQUEST FORM
                     ========================= -->
                <div class="form-card">

                    <div class="form-header">

                        <h2>Return Request Details</h2>

                        <p>
                            Provide a reason and short explanation for returning this asset.
                        </p>

                    </div>


                    <?php if (!$existing_request): ?>

                        <form
                            method="POST"
                            action="lan_manager_return_request.php?id=<?php echo $asset_id; ?>"
                            id="returnRequestForm"
                        >

                            <!-- Reason -->
                            <div class="form-group">

                                <label for="reason">
                                    Reason <span>*</span>
                                </label>

                                <select
                                    name="reason"
                                    id="reason"
                                    required
                                >

                                    <option value="">
                                        Select a reason
                                    </option>

                                    <option value="Not required anymore">
                                        Not required anymore
                                    </option>

                                    <option value="Asset malfunction">
                                        Asset malfunction
                                    </option>

                                    <option value="Replacement needed">
                                        Replacement needed
                                    </option>

                                    <option value="Upgrade required">
                                        Upgrade required
                                    </option>

                                    <option value="Other">
                                        Other
                                    </option>

                                </select>

                            </div>


                            <!-- Remarks -->
                            <div class="form-group">

                                <label for="remarks">
                                    Remarks <span>*</span>
                                </label>

                                <textarea
                                    name="remarks"
                                    id="remarks"
                                    maxlength="48"
                                    rows="4"
                                    placeholder="Enter a short explanation..."
                                    required
                                ></textarea>

                                <div class="character-count">
                                    <span id="characterCount">0</span>/48 characters
                                </div>

                            </div>


                            <!-- Notice -->
                            <div class="request-notice">

                                <div class="notice-icon">ℹ</div>

                                <div>

                                    <strong>What happens next?</strong>

                                    <p>
                                        Your request will be sent to the Branch Manager
                                        for review. The Branch Manager can approve or
                                        reject the request.
                                    </p>

                                    <p>
                                        If approved, the request will proceed to the
                                        ICT Admin for the next stage of processing.
                                    </p>

                                </div>

                            </div>


                            <!-- Buttons -->
                            <div class="form-actions">

                                <a
                                    href="lan_manager_asset_details.php?id=<?php echo $asset_id; ?>"
                                    class="btn secondary"
                                >
                                    Cancel
                                </a>

                                <button
                                    type="submit"
                                    class="btn primary"
                                    id="submitBtn"
                                >
                                    Submit Return Request
                                </button>

                            </div>

                        </form>

                    <?php else: ?>

                        <div class="already-requested">

                            <div class="already-icon">⏳</div>

                            <h3>Request Already Pending</h3>

                            <p>
                                A return request for this asset is already waiting
                                for Branch Manager approval.
                            </p>

                            <a
                                href="lan_manager_assets.php"
                                class="btn primary"
                            >
                                Back to My Assets
                            </a>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    </main>

</div>


<script src="lan_manager_return_request.js"></script>

</body>
</html>