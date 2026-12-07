<?php

session_start();

require_once "connection.php";

header("Content-Type: application/json");


/* =========================================================
   ICT ADMIN AUTHENTICATION
   ========================================================= */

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


/* =========================================================
   GET JSON INPUT
   ========================================================= */

$input = json_decode(
    file_get_contents("php://input"),
    true
);

$request_id = isset($input["request_id"])
    ? (int)$input["request_id"]
    : 0;


if ($request_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request ID."
    ]);
    exit;
}


/* =========================================================
   GET ICT ADMIN ID
   ========================================================= */

$admin_id = isset($_SESSION["user_id"])
    ? (int)$_SESSION["user_id"]
    : 0;


if ($admin_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid ICT Admin session."
    ]);
    exit;
}


/* =========================================================
   START TRANSACTION
   ========================================================= */

$conn->begin_transaction();


try {

    /* =====================================================
       1. GET RETURN REQUEST
       ===================================================== */

    $sql = "
        SELECT
            request_id,
            asset_id,
            requested_by,
            branch_id,
            status
        FROM request_record
        WHERE request_id = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception(
            "Failed to prepare request query: " . $conn->error
        );
    }

    $stmt->bind_param("i", $request_id);

    if (!$stmt->execute()) {
        throw new Exception(
            "Failed to retrieve return request: " . $stmt->error
        );
    }

    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();

        throw new Exception(
            "Return request not found."
        );
    }

    $request = $result->fetch_assoc();

    $stmt->close();


    /* =====================================================
       2. CHECK REQUEST STATUS
       ===================================================== */

    if ($request["status"] !== "Approved") {

        throw new Exception(
            "This request cannot be approved. Current status: "
            . $request["status"]
        );
    }


    $asset_id = (int)$request["asset_id"];
    $branch_id = (int)$request["branch_id"];


    if ($asset_id <= 0) {
        throw new Exception(
            "Invalid asset ID associated with this request."
        );
    }


    if ($branch_id <= 0) {
        throw new Exception(
            "Invalid branch ID associated with this request."
        );
    }


    /* =====================================================
       3. GET ASSET
       ===================================================== */

    $sql = "
        SELECT
            asset_id,
            asset_code,
            branch_id,
            status
        FROM branch_asset_portal_csv___asset_data
        WHERE asset_id = ?
        AND branch_id = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception(
            "Failed to prepare asset query: " . $conn->error
        );
    }

    $stmt->bind_param(
        "ii",
        $asset_id,
        $branch_id
    );

    if (!$stmt->execute()) {
        throw new Exception(
            "Failed to retrieve asset: " . $stmt->error
        );
    }

    $result = $stmt->get_result();

    if ($result->num_rows === 0) {

        $stmt->close();

        throw new Exception(
            "The asset was not found in the specified branch."
        );
    }

    $asset = $result->fetch_assoc();

    $stmt->close();


    /* =====================================================
       4. UPDATE ASSET STATUS
       ===================================================== */

    $asset_status = "Returned";

    $sql = "
        UPDATE branch_asset_portal_csv___asset_data
        SET status = ?
        WHERE asset_id = ?
        AND branch_id = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception(
            "Failed to prepare asset update: " . $conn->error
        );
    }

    $stmt->bind_param(
        "sii",
        $asset_status,
        $asset_id,
        $branch_id
    );

    if (!$stmt->execute()) {

        $error = $stmt->error;

        $stmt->close();

        throw new Exception(
            "Failed to update asset status: " . $error
        );
    }

    $stmt->close();


    /* =====================================================
       5. RECORD RETURN IN ASSET HISTORY
       ===================================================== */

    $action = "Returned";

    $remarks =
        "Asset returned after ICT Admin approval of request #"
        . $request_id;


    $sql = "
        INSERT INTO asset_history_csv___asset_history
        (
            asset_id,
            branch_id,
            action,
            performed_by,
            date_time,
            remarks
        )
        VALUES (?, ?, ?, ?, NOW(), ?)
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception(
            "Failed to prepare asset history query: "
            . $conn->error
        );
    }

    $stmt->bind_param(
        "iisis",
        $asset_id,
        $branch_id,
        $action,
        $admin_id,
        $remarks
    );

    if (!$stmt->execute()) {

        $error = $stmt->error;

        $stmt->close();

        throw new Exception(
            "Failed to record asset history: " . $error
        );
    }

    $stmt->close();


    /* =====================================================
       6. UPDATE RETURN REQUEST
       ===================================================== */

    $new_status = "Returned";

    $sql = "
        UPDATE request_record
        SET
            status = ?,
            admin_approved_by = ?,
            admin_decision_date = NOW()
        WHERE request_id = ?
        AND status = 'Approved'
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception(
            "Failed to prepare request update: "
            . $conn->error
        );
    }

    $stmt->bind_param(
        "sii",
        $new_status,
        $admin_id,
        $request_id
    );

    if (!$stmt->execute()) {

        $error = $stmt->error;

        $stmt->close();

        throw new Exception(
            "Failed to update return request: " . $error
        );
    }

    $stmt->close();


    /* =====================================================
       7. VERIFY REQUEST
       ===================================================== */

    $sql = "
        SELECT
            request_id,
            status,
            admin_approved_by,
            admin_decision_date
        FROM request_record
        WHERE request_id = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception(
            "Failed to prepare verification query: "
            . $conn->error
        );
    }

    $stmt->bind_param(
        "i",
        $request_id
    );

    if (!$stmt->execute()) {
        throw new Exception(
            "Failed to verify request: " . $stmt->error
        );
    }

    $result = $stmt->get_result();

    $verified = $result->fetch_assoc();

    $stmt->close();


    if (!$verified) {
        throw new Exception(
            "Verification failed: request #"
            . $request_id
            . " was not found."
        );
    }


    if ($verified["status"] !== "Returned") {
        throw new Exception(
            "Verification failed: request status is "
            . $verified["status"]
        );
    }


    if ((int)$verified["admin_approved_by"] !== $admin_id) {
        throw new Exception(
            "Verification failed: ICT Admin ID was not saved correctly."
        );
    }


    /* =====================================================
       8. COMMIT
       ===================================================== */

    $conn->commit();


    /* =====================================================
       SUCCESS RESPONSE
       ===================================================== */

    echo json_encode([
        "success" => true,
        "message" => "Return request approved successfully.",
        "request_id" => $request_id,
        "asset_id" => $asset_id,
        "asset_code" => $asset["asset_code"]
    ]);

    exit;


} catch (Exception $e) {

    /* =====================================================
       ROLLBACK
       ===================================================== */

    $conn->rollback();

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);

    exit;
}

?>