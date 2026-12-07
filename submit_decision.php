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
| Read JSON data
|--------------------------------------------------------------------------
*/

$data = json_decode(
    file_get_contents("php://input"),
    true
);


if (!$data) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request data."
    ]);

    exit;
}


$request_id = isset($data["request_id"])
    ? (int)$data["request_id"]
    : 0;


$decision = isset($data["decision"])
    ? trim($data["decision"])
    : "";


$manager_remarks = isset($data["manager_remarks"])
    ? trim($data["manager_remarks"])
    : "";


$manager_id = (int)$_SESSION["user_id"];

$branch_id = (int)$_SESSION["branch_id"];


/*
|--------------------------------------------------------------------------
| Validate request ID
|--------------------------------------------------------------------------
*/

if ($request_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request ID."
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| Validate decision
|--------------------------------------------------------------------------
*/

if ($decision !== "approve" &&
    $decision !== "reject") {

    echo json_encode([
        "success" => false,
        "message" => "Please select Approve or Reject."
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| Convert decision to database value
|--------------------------------------------------------------------------
*/

$status = ($decision === "approve")
    ? "Approved"
    : "Rejected";


/*
|--------------------------------------------------------------------------
| Check that request belongs to manager's branch
|--------------------------------------------------------------------------
*/

$check_sql = "

    SELECT
        request_id,
        status

    FROM request_record

    WHERE request_id = ?
    AND branch_id = ?

    LIMIT 1

";


$check_stmt = $conn->prepare($check_sql);

$check_stmt->bind_param(
    "ii",
    $request_id,
    $branch_id
);

$check_stmt->execute();

$check_result = $check_stmt->get_result();


if ($check_result->num_rows === 0) {

    echo json_encode([
        "success" => false,
        "message" => "Request not found or does not belong to your branch."
    ]);

    exit;
}


$current_request = $check_result->fetch_assoc();


/*
|--------------------------------------------------------------------------
| Prevent changing an already decided request
|--------------------------------------------------------------------------
*/

if ($current_request["status"] !== "Pending") {

    echo json_encode([
        "success" => false,
        "message" => "This request has already been decided."
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| Update request
|--------------------------------------------------------------------------
*/

$update_sql = "

    UPDATE request_record

    SET

        status = ?,

        approved_by = ?,

        decision_date = NOW(),

        manager_remarks = ?

    WHERE request_id = ?

    AND branch_id = ?

    AND status = 'Pending'

";


$update_stmt = $conn->prepare($update_sql);


/*
|--------------------------------------------------------------------------
| approved_by is currently VARCHAR(1)
|--------------------------------------------------------------------------
*/

$manager_id_string = (string)$manager_id;


$update_stmt->bind_param(

    "sisii",

    $status,
    $manager_id_string,
    $manager_remarks,
    $request_id,
    $branch_id

);


if (!$update_stmt->execute()) {

    echo json_encode([
        "success" => false,
        "message" => "Failed to update request: " . $update_stmt->error
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| Success
|--------------------------------------------------------------------------
*/

echo json_encode([

    "success" => true,

    "message" =>
        "Request has been " . strtolower($status) . " successfully.",

    "status" => $status

]);


$conn->close();

?>