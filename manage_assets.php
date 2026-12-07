<?php
session_start();

require_once "connection.php";

// ICT Admin authentication
if (
    !isset($_SESSION["user_type"]) ||
    !in_array($_SESSION["user_type"], ["ICT Admin", "ICT Administrator"])
) {
    header("Location: login.html");
    exit;
}

$adminName = $_SESSION["full_name"] ?? "ICT Admin";

// Get all assets
$sql = "
    SELECT
        a.asset_id,
        a.asset_code,
        a.category_id,
        ai.category_name,
        a.brand,
        a.model,
        a.serial_number,
        a.purchase_date,
        a.warranty,
        a.EOS,
        a.EOL,
        a.branch_id,
        br.branch_name,
        a.status,
        a.last_updated,
        a.custodian,
        a.purpose,
        a.operating_system,
        a.vendor,
        a.monitor_sl,
        a.cost,
        a.remarks
    FROM branch_asset_portal_csv___asset_data a
    LEFT JOIN asset_info ai
        ON a.category_id = ai.category_id
    LEFT JOIN branch_record br
        ON a.branch_id = br.branch_id
    ORDER BY a.asset_id ASC
";

$result = $conn->query($sql);

// Get categories
$categorySql = "
    SELECT category_id, category_name
    FROM asset_info
    ORDER BY category_id
";

$categoryResult = $conn->query($categorySql);

// Get active branches
$branchSql = "
    SELECT
        MIN(branch_id) AS branch_id,
        branch_name
    FROM branch_record
    WHERE status = 'Active'
    GROUP BY branch_name
    ORDER BY branch_name ASC
";

$branchResult = $conn->query($branchSql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Assets | NCC Bank</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="Ict_manage_assets.css">
</head>

<body>

<div class="app-shell">

    <!-- TOP BAR -->
    <div class="topbar">
        <div class="brand">
            <div class="logo-icon"></div>
        </div>

        <div class="right">
            <span id="adminName">
                <?= htmlspecialchars($adminName) ?>
            </span>

            <div class="avatar">&#128100;</div>
        </div>
    </div>


    <div class="layout">

        <!-- SIDEBAR -->
        <div class="sidebar">

            <a class="nav-item" href="admin_dashboard.html">
                <span class="nav-icon">&#127968;</span>
                Dashboard
            </a>

            <a class="nav-item active" href="manage_assets.php">
                <span class="nav-icon">&#128203;</span>
                Manage Assets
            </a>

            <!-- <a class="nav-item" href="manage_branches.html">
                <span class="nav-icon">&#127970;</span>
                Manage Branches
            </a> -->

            <!-- <a class="nav-item" href="manage_users.html">
                <span class="nav-icon">&#128101;</span>
                Manage Users
            </a> -->

            <a class="nav-item" href="admin_return_requests.php">
                <span class="nav-icon">&#8617;</span>
                Return Requests
            </a>

            <a class="nav-item" href="reports.php">
                <span class="nav-icon">&#128202;</span>
                Reports
            </a>

            <a class="nav-item" href="login.html">
                <span class="nav-icon">&#8594;</span>
                Logout
            </a>

        </div>


        <!-- MAIN CONTENT -->
        <div class="main-content">

            <div class="page-heading">

                <div>
                    <h1>Manage Assets</h1>
                    <p>View, assign, update and remove branch assets.</p>
                </div>

                <button class="add-btn" onclick="openAddModal()">
                    + Add New Asset
                </button>

            </div>


            <!-- SEARCH -->
            <div class="toolbar">

                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search by asset code, brand, model or serial number..."
                >

                <select id="branchFilter">
                    <option value="">All Branches</option>

                    <?php
                    if ($branchResult && $branchResult->num_rows > 0) {
                        while ($branch = $branchResult->fetch_assoc()) {
                            echo '<option value="' . $branch["branch_id"] . '">'
                                . htmlspecialchars($branch["branch_name"])
                                . '</option>';
                        }
                    }
                    ?>
                </select>

                <select id="statusFilter">
                    <option value="">All Status</option>
                    <option value="Available">Available</option>
                    <option value="Assigned">Assigned</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="Returned">Returned</option>
                </select>

            </div>


            <!-- ASSET TABLE -->
            <div class="panel">

                <div class="table-wrap">

                    <table class="data-table" id="assetTable">

                        <thead>
                            <tr>
    <th>ID</th>
    <th>Asset Code</th>
    <th>Category ID</th>
    <th>Category</th>
    <th>Brand</th>
    <th>Model</th>
    <th>Serial Number</th>
    <th>Purchase Date</th>
    <th>Warranty</th>
    <th>EOS</th>
    <th>EOL</th>
    <th>Branch ID</th>
    <th>Branch</th>
    <th>Status</th>
    <th>Last Updated</th>
    <th>Custodian</th>
    <th>Purpose</th>
    <th>Operating System</th>
    <th>Vendor</th>
    <th>Monitor SL</th>
    <th>Cost</th>
    <th>Remarks</th>
    <th>Action</th>
</tr>
                        </thead>

                        <tbody>

                        <?php if ($result && $result->num_rows > 0): ?>

                            <?php while ($asset = $result->fetch_assoc()): ?>

                                <tr
                                    data-branch="<?= (int)$asset["branch_id"] ?>"
                                    data-status="<?= htmlspecialchars($asset["status"] ?? "") ?>"
                                >

                                    <td>
    <?= (int)$asset["asset_id"] ?>
</td>

<td class="asset-code">
    <?= htmlspecialchars($asset["asset_code"] ?? "") ?>
</td>

<td>
    <?= (int)$asset["category_id"] ?>
</td>

<td>
    <?= htmlspecialchars($asset["category_name"] ?? "Unknown") ?>
</td>

<td>
    <?= htmlspecialchars($asset["brand"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["model"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["serial_number"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["purchase_date"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["warranty"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["EOS"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["EOL"] ?? "") ?>
</td>

<td>
    <?= (int)$asset["branch_id"] ?>
</td>

<td>
    <?= htmlspecialchars($asset["branch_name"] ?? "Unassigned") ?>
</td>

<td>
    <span class="status">
        <?= htmlspecialchars($asset["status"] ?? "") ?>
    </span>
</td>

<td>
    <?= htmlspecialchars($asset["last_updated"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["custodian"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["purpose"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["operating_system"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["vendor"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["monitor_sl"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["cost"] ?? "") ?>
</td>

<td>
    <?= htmlspecialchars($asset["remarks"] ?? "") ?>
</td>

                                    <td>

                                        <button
                                            class="edit-btn"
                                            onclick='editAsset(<?= json_encode($asset) ?>)'
                                        >
                                            Edit
                                        </button>

                                        <button
                                            class="delete-btn"
                                            onclick="deleteAsset(<?= (int)$asset['asset_id'] ?>, '<?= htmlspecialchars($asset['asset_code'], ENT_QUOTES) ?>')"
                                        >
                                            Delete
                                        </button>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="empty-state">
                                    No assets found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>


<!-- ================= ADD ASSET MODAL ================= -->

<div class="modal" id="addModal">

    <div class="modal-content">

        <div class="modal-header">
            <h2>Add New Asset</h2>
            <button onclick="closeAddModal()">×</button>
        </div>

        <form action="admin_add_asset.php" method="POST">

            <div class="form-grid">

                <div>
                    <label>Asset Code</label>
                    <input type="text" name="asset_code" maxlength="8" required>
                </div>

                <div>
                    <label>Category</label>

                    <select name="category_id" required>

                        <option value="">Select Category</option>

                        <?php
                        if ($categoryResult && $categoryResult->num_rows > 0) {
                            while ($category = $categoryResult->fetch_assoc()) {
                                echo '<option value="' . $category["category_id"] . '">'
                                    . htmlspecialchars($category["category_name"])
                                    . '</option>';
                            }
                        }
                        ?>

                    </select>
                </div>


                <div>
                    <label>Brand</label>
                    <input type="text" name="brand" maxlength="7" required>
                </div>


                <div>
                    <label>Model</label>
                    <input type="text" name="model" maxlength="15" required>
                </div>


                <div>
                    <label>Serial Number</label>
                    <input type="text" name="serial_number" maxlength="11">
                </div>


                <div>
                    <label>Purchase Date</label>
                    <input type="date" name="purchase_date">
                </div>


                <div>
                    <label>Warranty</label>
                    <input type="text" name="warranty" maxlength="7" placeholder="3 Years">
                </div>


                <div>
                    <label>Branch</label>

                    <select name="branch_id" required>

                        <option value="">Select Branch</option>

                        <?php
                        $branchResult2 = $conn->query("
                            SELECT branch_id, branch_name
                            FROM branch_record
                            WHERE status = 'Active'
                            ORDER BY branch_id ASC
                        ");

                        if ($branchResult2 && $branchResult2->num_rows > 0) {

                            while ($branch = $branchResult2->fetch_assoc()) {

                                echo '<option value="' . $branch["branch_id"] . '">'
                                    . htmlspecialchars($branch["branch_name"])
                                    . '</option>';
                            }
                        }
                        ?>

                    </select>
                </div>


                <div>
                    <label>Status</label>

                    <select name="status" required>
                        <option value="Available">Available</option>
                        <option value="Assigned">Assigned</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>

                </div>

            </div>


            <div class="modal-actions">

                <button type="button" class="cancel-btn" onclick="closeAddModal()">
                    Cancel
                </button>

                <button type="submit" class="save-btn">
                    Add Asset
                </button>

            </div>

        </form>

    </div>

</div>


<!-- ================= EDIT ASSET MODAL ================= -->

<div class="modal" id="editModal">

    <div class="modal-content">

        <div class="modal-header">

            <h2>Edit Asset</h2>

            <button onclick="closeEditModal()">×</button>

        </div>


        <form action="admin_edit_asset.php" method="POST">

            <input type="hidden" name="asset_id" id="edit_asset_id">


            <div class="form-grid">

                <div>
                    <label>Asset Code</label>
                    <input type="text" name="asset_code" id="edit_asset_code" maxlength="8" required>
                </div>


                <div>
                    <label>Category</label>

                    <select name="category_id" id="edit_category_id" required>

                        <?php
                        $categoryResult2 = $conn->query("
                            SELECT category_id, category_name
                            FROM asset_info
                            ORDER BY category_id
                        ");

                        if ($categoryResult2) {

                            while ($category = $categoryResult2->fetch_assoc()) {

                                echo '<option value="' . $category["category_id"] . '">'
                                    . htmlspecialchars($category["category_name"])
                                    . '</option>';
                            }
                        }
                        ?>

                    </select>

                </div>


                <div>
                    <label>Brand</label>
                    <input type="text" name="brand" id="edit_brand" maxlength="7" required>
                </div>


                <div>
                    <label>Model</label>
                    <input type="text" name="model" id="edit_model" maxlength="15" required>
                </div>


                <div>
                    <label>Serial Number</label>
                    <input type="text" name="serial_number" id="edit_serial_number" maxlength="11">
                </div>


                <div>
                    <label>Purchase Date</label>
                    <input type="date" name="purchase_date" id="edit_purchase_date">
                </div>


                <div>
                    <label>Warranty</label>
                    <input type="text" name="warranty" id="edit_warranty" maxlength="7">
                </div>


                <div>
                    <label>Branch</label>

                    <select name="branch_id" id="edit_branch_id" required>

                        <?php
                        $branchResult3 = $conn->query("
                            SELECT branch_id, branch_name
                            FROM branch_record
                            WHERE status = 'Active'
                            ORDER BY branch_id
                        ");

                        if ($branchResult3) {

                            while ($branch = $branchResult3->fetch_assoc()) {

                                echo '<option value="' . $branch["branch_id"] . '">'
                                    . htmlspecialchars($branch["branch_name"])
                                    . '</option>';
                            }
                        }
                        ?>

                    </select>

                </div>


                <div>
                    <label>Status</label>

                    <select name="status" id="edit_status" required>
                        <option value="Available">Available</option>
                        <option value="Assigned">Assigned</option>
                        <option value="Maintenance">Maintenance</option>
                        <option value="Returned">Returned</option>
                    </select>

                </div>

            </div>


            <div class="modal-actions">

                <button type="button" class="cancel-btn" onclick="closeEditModal()">
                    Cancel
                </button>

                <button type="submit" class="save-btn">
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>


<script src="manage_assets.js"></script>

</body>
</html>