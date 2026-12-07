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

if ($asset_id <= 0) {
    die("Invalid asset ID.");
}


// Get asset information before deleting
$sql = "
    SELECT
        asset_id,
        asset_code,
        branch_id
    FROM branch_asset_portal_csv___asset_data
    WHERE asset_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $asset_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Asset not found.");
}

$asset = $result->fetch_assoc();


// Delete asset
$delete = $conn->prepare("
    DELETE FROM branch_asset_portal_csv___asset_data
    WHERE asset_id = ?
    AND branch_id = ?
");

$delete->bind_param(
    "ii",
    $asset_id,
    $asset["branch_id"]
);


if ($delete->execute()) {

    header("Location: manage_assets.php?success=deleted");
    exit;

} else {

    die("Failed to delete asset: " . $delete->error);
}
?>