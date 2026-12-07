function openAddModal() {
    document.getElementById("addModal").classList.add("show");
}

function closeAddModal() {
    document.getElementById("addModal").classList.remove("show");
}

function closeEditModal() {
    document.getElementById("editModal").classList.remove("show");
}


function editAsset(asset) {

    document.getElementById("edit_asset_id").value = asset.asset_id;
    document.getElementById("edit_asset_code").value = asset.asset_code || "";
    document.getElementById("edit_category_id").value = asset.category_id || "";
    document.getElementById("edit_brand").value = asset.brand || "";
    document.getElementById("edit_model").value = asset.model || "";
    document.getElementById("edit_serial_number").value = asset.serial_number || "";
    document.getElementById("edit_purchase_date").value = asset.purchase_date || "";
    document.getElementById("edit_warranty").value = asset.warranty || "";
    document.getElementById("edit_branch_id").value = asset.branch_id || "";
    document.getElementById("edit_status").value = asset.status || "";

    document.getElementById("editModal").classList.add("show");
}


function deleteAsset(assetId, assetCode) {

    const confirmed = confirm(
        "Are you sure you want to delete asset " +
        assetCode +
        "?\n\nThis will permanently remove it from the database."
    );

    if (!confirmed) {
        return;
    }


    const form = document.createElement("form");

    form.method = "POST";
    form.action = "admin_delete_asset.php";

    const input = document.createElement("input");

    input.type = "hidden";
    input.name = "asset_id";
    input.value = assetId;

    form.appendChild(input);

    document.body.appendChild(form);

    form.submit();
}


// SEARCH
document.getElementById("searchInput").addEventListener("input", filterAssets);


// BRANCH FILTER
document.getElementById("branchFilter").addEventListener("change", filterAssets);


// STATUS FILTER
document.getElementById("statusFilter").addEventListener("change", filterAssets);


function filterAssets() {

    const search =
        document.getElementById("searchInput").value.toLowerCase();

    const branch =
        document.getElementById("branchFilter").value;

    const status =
        document.getElementById("statusFilter").value;


    const rows =
        document.querySelectorAll("#assetTable tbody tr");


    rows.forEach(row => {

        const text = row.innerText.toLowerCase();

        const rowBranch = row.dataset.branch;
        const rowStatus = row.dataset.status;


        const matchesSearch =
            text.includes(search);

        const matchesBranch =
            branch === "" || rowBranch === branch;

        const matchesStatus =
            status === "" || rowStatus === status;


        if (
            matchesSearch &&
            matchesBranch &&
            matchesStatus
        ) {

            row.style.display = "";

        } else {

            row.style.display = "none";

        }

    });
}


// Close modal by clicking outside
window.addEventListener("click", function(event) {

    const addModal =
        document.getElementById("addModal");

    const editModal =
        document.getElementById("editModal");


    if (event.target === addModal) {
        closeAddModal();
    }

    if (event.target === editModal) {
        closeEditModal();
    }

});