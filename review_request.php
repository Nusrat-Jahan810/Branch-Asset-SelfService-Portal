<?php

session_start();

header("Content-Type: application/json");

require_once "connection.php";


/*
|--------------------------------------------------------------------------
| Check login
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| Check Branch Manager
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_type"]) ||
    $_SESSION["user_type"] !== "Branch Manager") {

    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access."
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| Get request ID from URL
|--------------------------------------------------------------------------
*/

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request ID."
    ]);

    exit;
}


$request_id = (int) $_GET["id"];

$branch_id = (int) $_SESSION["branch_id"];


/*
|--------------------------------------------------------------------------
| Get request information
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
        rr.approved_by,
        rr.decision_date,
        rr.manager_remarks,

        ba.asset_code,
        ba.brand,
        ba.model,
        ba.serial_number,
        ba.purchase_date,
        ba.warranty,
        ba.status AS asset_status,

        ai.category_name,

        br.branch_name,

        u.full_name AS requester_name

    FROM request_record rr

    LEFT JOIN branch_asset_portal_csv___asset_data ba
        ON rr.asset_id = ba.asset_id

    LEFT JOIN asset_info ai
        ON ba.category_id = ai.category_id

    LEFT JOIN branch_record br
        ON rr.branch_id = br.branch_id

    LEFT JOIN users u
        ON rr.requested_by = u.user_id

    WHERE rr.request_id = ?
    AND rr.branch_id = ?

    LIMIT 1

";


$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ii",
    $request_id,
    $branch_id
);

$stmt->execute();

$result = $stmt->get_result();


if ($result->num_rows === 0) {

    echo json_encode([
        "success" => false,
        "message" => "Request not found or does not belong to your branch."
    ]);

    exit;
}


$request = $result->fetch_assoc();


/*
|--------------------------------------------------------------------------
| Return data
|--------------------------------------------------------------------------
*/

echo json_encode([

    "success" => true,

    "request" => $request,

    "manager" => [
        "user_id" => $_SESSION["user_id"],
        "full_name" => $_SESSION["full_name"],
        "branch_id" => $_SESSION["branch_id"]
    ]

]);


$conn->close();

?>