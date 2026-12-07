<?php

session_start();

require_once "connection.php";

if (
    !isset($_SESSION["user_type"]) ||
    !in_array($_SESSION["user_type"], ["ICT Admin", "ICT Administrator"])
) {
    die("Unauthorized access.");
}


$asset_code = trim($_POST["asset_code"] ?? "");
$category_id = (int)($_POST["category_id"] ?? 0);
$brand = trim($_POST["brand"] ?? "");
$model = trim($_POST["model"] ?? "");
$serial_number = trim($_POST["serial_number"] ?? "");
$purchase_date = trim($_POST["purchase_date"] ?? "");
$warranty = trim($_POST["warranty"] ?? "");
$branch_id = (int)($_POST["branch_id"] ?? 0);
$status = trim($_POST["status"] ?? "Available");


if (
    $asset_code === "" ||
    $category_id <= 0 ||
    $brand === "" ||
    $model === "" ||
    $branch_id <= 0
) {
    die("Please fill in all required fields.");
}


// Check asset code
$check = $conn->prepare("
    SELECT asset_id
    FROM branch_asset_portal_csv___asset_data
    WHERE asset_code = ?
    LIMIT 1
");

$check->bind_param("s", $asset_code);
$check->execute();
$checkResult = $check->get_result();

if ($checkResult->num_rows > 0) {
    die("An asset with this asset code already exists.");
}


// Insert
$sql = "
    INSERT INTO branch_asset_portal_csv___asset_data
    (
        asset_code,
        category_id,
        brand,
        model,
        serial_number,
        purchase_date,
        warranty,
        branch_id,
        status,
        last_updated
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sisssssis",
    $asset_code,
    $category_id,
    $brand,
    $model,
    $serial_number,
    $purchase_date,
    $warranty,
    $branch_id,
    $status
);


if ($stmt->execute()) {

    header("Location: manage_assets.php?success=added");
    exit;

} else {

    die("Failed to add asset: " . $stmt->error);
}
?>