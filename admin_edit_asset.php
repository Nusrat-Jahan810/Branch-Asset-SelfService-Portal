<?php

session_start();

require_once "connection.php";

if (
    !isset($_SESSION["user_type"]) ||
    !in_array($_SESSION["user_type"], ["ICT Admin", "ICT Administrator"])
) {
    die("Unauthorized access.");
}

$asset_id = (int)($_POST["asset_id"] ?? 0);
$asset_code = trim($_POST["asset_code"] ?? "");
$category_id = (int)($_POST["category_id"] ?? 0);
$brand = trim($_POST["brand"] ?? "");
$model = trim($_POST["model"] ?? "");
$serial_number = trim($_POST["serial_number"] ?? "");
$purchase_date = trim($_POST["purchase_date"] ?? "");
$warranty = trim($_POST["warranty"] ?? "");
$branch_id = (int)($_POST["branch_id"] ?? 0);
$status = trim($_POST["status"] ?? "");

if (
    $asset_id <= 0 ||
    $asset_code === "" ||
    $category_id <= 0 ||
    $brand === "" ||
    $model === "" ||
    $branch_id <= 0 ||
    $status === ""
) {
    die("Invalid asset information.");
}


// Check asset exists
$check = $conn->prepare("
    SELECT asset_id
    FROM branch_asset_portal_csv___asset_data
    WHERE asset_id = ?
    LIMIT 1
");

$check->bind_param("i", $asset_id);
$check->execute();

if ($check->get_result()->num_rows === 0) {
    die("Asset not found.");
}


// Check duplicate asset code
$duplicate = $conn->prepare("
    SELECT asset_id
    FROM branch_asset_portal_csv___asset_data
    WHERE asset_code = ?
    AND asset_id != ?
    LIMIT 1
");

$duplicate->bind_param("si", $asset_code, $asset_id);
$duplicate->execute();

if ($duplicate->get_result()->num_rows > 0) {
    die("Another asset already uses this asset code.");
}


// Update asset
$sql = "
    UPDATE branch_asset_portal_csv___asset_data
    SET
        asset_code = ?,
        category_id = ?,
        brand = ?,
        model = ?,
        serial_number = ?,
        purchase_date = ?,
        warranty = ?,
        branch_id = ?,
        status = ?,
        last_updated = NOW()
    WHERE asset_id = ?
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sisssssisi",
    $asset_code,
    $category_id,
    $brand,
    $model,
    $serial_number,
    $purchase_date,
    $warranty,
    $branch_id,
    $status,
    $asset_id
);


if ($stmt->execute()) {

    header("Location: manage_assets.php?success=updated");
    exit;

} else {

    die("Failed to update asset: " . $stmt->error);
}
?>