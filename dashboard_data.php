<?php

session_start();

header("Content-Type: application/json");

require_once "connection.php";


/*
|--------------------------------------------------------------------------
| Check whether user is logged in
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
| Check user type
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
| Get logged-in user's branch
|--------------------------------------------------------------------------
*/

$branch_id = $_SESSION["branch_id"];


/*
|--------------------------------------------------------------------------
| Get branch information
|--------------------------------------------------------------------------
*/

$branch_sql = "
    SELECT
        branch_id,
        branch_name,
        branch_code
    FROM branch_record
    WHERE branch_id = ?
    AND status = 'Active'
    LIMIT 1
";

$branch_stmt = $conn->prepare($branch_sql);

$branch_stmt->bind_param("i", $branch_id);

$branch_stmt->execute();

$branch_result = $branch_stmt->get_result();

$branch = $branch_result->fetch_assoc();


/*
|--------------------------------------------------------------------------
| Get request statistics
|--------------------------------------------------------------------------
*/

$stats_sql = "
    SELECT

        SUM(CASE
            WHEN status = 'Pending'
            THEN 1 ELSE 0
        END) AS pending,

        SUM(CASE
            WHEN status = 'Approved'
            THEN 1 ELSE 0
        END) AS approved,

        SUM(CASE
            WHEN status = 'Rejected'
            THEN 1 ELSE 0
        END) AS rejected,

        COUNT(*) AS total

    FROM request_record

    WHERE branch_id = ?
";

$stats_stmt = $conn->prepare($stats_sql);

$stats_stmt->bind_param("i", $branch_id);

$stats_stmt->execute();

$stats_result = $stats_stmt->get_result();

$stats = $stats_result->fetch_assoc();


/*
|--------------------------------------------------------------------------
| Get recent return requests
|--------------------------------------------------------------------------
|
| asset table:
| branch_asset_portal_csv___asset_data
|
| category table:
| asset_info
|
| user table:
| users
|--------------------------------------------------------------------------
*/

$request_sql = "
    SELECT

        rr.request_id,

        rr.asset_id,

        ba.asset_code,

        ba.brand,

        ba.model,

        ai.category_name,

        u.full_name AS requested_by,

        rr.request_date,

        rr.status,

        rr.reason

    FROM request_record rr

    LEFT JOIN branch_asset_portal_csv___asset_data ba
        ON rr.asset_id = ba.asset_id

    LEFT JOIN asset_info ai
        ON ba.category_id = ai.category_id

    LEFT JOIN users u
        ON rr.requested_by = u.user_id

    WHERE rr.branch_id = ?

    ORDER BY rr.request_date DESC

    LIMIT 5
";


$request_stmt = $conn->prepare($request_sql);

$request_stmt->bind_param("i", $branch_id);

$request_stmt->execute();

$request_result = $request_stmt->get_result();


$requests = [];


while ($row = $request_result->fetch_assoc()) {

    $requests[] = $row;

}


/*
|--------------------------------------------------------------------------
| Return JSON
|--------------------------------------------------------------------------
*/

echo json_encode([

    "success" => true,

    "user" => [
        "user_id" => $_SESSION["user_id"],
        "full_name" => $_SESSION["full_name"],
        "username" => $_SESSION["username"],
        "user_type" => $_SESSION["user_type"]
    ],

    "branch" => $branch,

    "stats" => [

        "pending" => (int)$stats["pending"],

        "approved" => (int)$stats["approved"],

        "rejected" => (int)$stats["rejected"],

        "total" => (int)$stats["total"]

    ],

    "requests" => $requests

]);


$conn->close();

?>