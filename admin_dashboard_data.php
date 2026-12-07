<?php

session_start();

header("Content-Type: application/json");

require_once "connection.php";


/* =========================
   ICT ADMIN AUTHENTICATION
   ========================= */

if (
    !isset($_SESSION["user_type"]) ||
    $_SESSION["user_type"] !== "ICT Admin"
) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);
    exit;
}


/* =========================
   ADMIN NAME
   ========================= */

$adminName = $_SESSION["full_name"] ?? "ICT Admin";


/* =========================
   TOTAL ASSETS
   ========================= */

$totalAssets = 0;

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM branch_asset_portal_csv___asset_data
");

if ($result) {
    $row = $result->fetch_assoc();
    $totalAssets = (int)$row["total"];
}


/* =========================
   AVAILABLE ASSETS
   ========================= */

$availableAssets = 0;

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM branch_asset_portal_csv___asset_data
    WHERE status = 'Available'
");

if ($result) {
    $row = $result->fetch_assoc();
    $availableAssets = (int)$row["total"];
}


/* =========================
   ACTIVE BRANCHES
   ========================= */

$totalBranches = 0;

$result = $conn->query("
    SELECT COUNT(DISTINCT branch_id) AS total
    FROM branch_record
    WHERE status = 'Active'
");

if ($result) {
    $row = $result->fetch_assoc();
    $totalBranches = (int)$row["total"];
}


/* =========================
   RETURN REQUESTS WAITING
   FOR ICT ADMIN
   ========================= */

$returnRequests = [];

$sql = "
    SELECT
        rr.request_id,
        rr.asset_id,
        rr.branch_id,
        rr.request_date,
        rr.status,

        a.asset_code,

        ai.category_name,

        a.brand,
        a.model,

        br.branch_name

    FROM request_record rr

    LEFT JOIN branch_asset_portal_csv___asset_data a
        ON rr.asset_id = a.asset_id

    LEFT JOIN asset_info ai
        ON a.category_id = ai.category_id

    LEFT JOIN branch_record br
        ON rr.branch_id = br.branch_id

    WHERE rr.status = 'Approved'

    ORDER BY rr.request_id DESC

    LIMIT 10
";


$result = $conn->query($sql);

if ($result) {

    while ($row = $result->fetch_assoc()) {

        $returnRequests[] = [
            "request_id" => (int)$row["request_id"],
            "branch_id" => (int)$row["branch_id"],
            "branch_name" => $row["branch_name"] ?? "Unknown Branch",
            "asset_code" => $row["asset_code"] ?? "N/A",
            "asset_name" => $row["category_name"] ?? "Unknown Asset",
            "brand" => $row["brand"] ?? "",
            "model" => $row["model"] ?? "",
            "request_date" => $row["request_date"] ?? "",
            "status" => $row["status"]
        ];
    }
}


/* =========================
   RETURN REQUEST COUNT
   ========================= */

$pendingReturns = count($returnRequests);


/* =========================
   SEND RESPONSE
   ========================= */

echo json_encode([
    "success" => true,

    "admin_name" => $adminName,

    "stats" => [
        "total_assets" => $totalAssets,
        "available_assets" => $availableAssets,
        "total_branches" => $totalBranches,
        "return_requests" => $pendingReturns
    ],

    "return_requests" => $returnRequests
]);

?>