<?php

header("Content-Type: application/json; charset=UTF-8");


// =====================================================
// DATABASE CONNECTION
// =====================================================

$host = "localhost";
$user = "root";
$password = "";
$database = "nusrat";


$conn = new mysqli(
    $host,
    $user,
    $password,
    $database
);


if ($conn->connect_error) {

    echo json_encode([
        "success" => false,
        "message" => "Database connection failed: "
                     . $conn->connect_error
    ]);

    exit;

}


$conn->set_charset("utf8");


// =====================================================
// GET ACTION
// =====================================================

$action =
    isset($_GET["action"])
    ? $_GET["action"]
    : "";


// =====================================================
// BRANCH LIST
// =====================================================

if ($action === "branches") {

    $sql = "
    SELECT
        MIN(branch_id) AS branch_id,
        branch_name
    FROM branch_record
    GROUP BY branch_name
    ORDER BY branch_name ASC
";


    $result =
        $conn->query($sql);


    $branches = [];


    if ($result) {

        while ($row = $result->fetch_assoc()) {

            $branches[] = $row;

        }

    }


    echo json_encode([
        "success" => true,
        "branches" => $branches
    ]);

    exit;
}


// =====================================================
// GENERATE REPORT
// =====================================================

if ($action === "generate") {


    $reportType =
        isset($_GET["report_type"])
        ? $_GET["report_type"]
        : "asset_summary";


    $branchId =
        isset($_GET["branch_id"])
        ? $_GET["branch_id"]
        : "";


    $fromDate =
        isset($_GET["from_date"])
        ? $_GET["from_date"]
        : "";


    $toDate =
        isset($_GET["to_date"])
        ? $_GET["to_date"]
        : "";


    // -----------------------------------------------
    // DATE VALIDATION
    // -----------------------------------------------

    if (
        empty($fromDate) ||
        empty($toDate)
    ) {

        echo json_encode([
            "success" => false,
            "message" => "Date is required."
        ]);

        exit;

    }


    if ($fromDate > $toDate) {

        echo json_encode([
            "success" => false,
            "message" => "Invalid date range."
        ]);

        exit;

    }


    // =================================================
    // ASSET SUMMARY
    // =================================================

    if ($reportType === "asset_summary") {


        $where = "
            WHERE a.purchase_date >= ?
            AND a.purchase_date <= ?
        ";


        $types = "ss";

        $params = [
            $fromDate,
            $toDate
        ];


        if ($branchId !== "") {

            $where .= "
                AND a.branch_id = ?
            ";

            $types .= "i";

            $params[] =
                (int)$branchId;

        }


        // ---------------------------------------------
        // TOTAL / ACTIVE / RETURNED / WARRANTY
        // ---------------------------------------------

        $sqlStats = "
            SELECT

                COUNT(*) AS total_assets,

                SUM(
                    CASE
                        WHEN LOWER(a.status)
                        IN ('active','available','assigned')
                        THEN 1
                        ELSE 0
                    END
                ) AS active_assets,

                SUM(
                    CASE
                        WHEN LOWER(a.status)
                        IN ('returned','return')
                        THEN 1
                        ELSE 0
                    END
                ) AS returned_assets,

                SUM(
                    CASE
                        WHEN a.warranty IS NOT NULL
                        AND a.warranty <> ''
                        THEN 1
                        ELSE 0
                    END
                ) AS warranty_assets

            FROM
                `branch_asset_portal_csv___asset_data` a

            $where
        ";


        $stmt =
            $conn->prepare($sqlStats);


        $stmt->bind_param(
            $types,
            ...$params
        );


        $stmt->execute();


        $stats =
            $stmt->get_result()
                 ->fetch_assoc();


        // ---------------------------------------------
        // CATEGORY DATA
        // ---------------------------------------------

        $sqlCategory = "

            SELECT

                COALESCE(
                    c.category_name,
                    'Unknown'
                ) AS category_name,

                COUNT(*) AS total

            FROM
                `branch_asset_portal_csv___asset_data` a

            LEFT JOIN
                asset_info c
                ON a.category_id = c.category_id

            $where

            GROUP BY
                a.category_id,
                c.category_name

            ORDER BY
                total DESC

        ";


        $stmt =
            $conn->prepare($sqlCategory);


        $stmt->bind_param(
            $types,
            ...$params
        );


        $stmt->execute();


        $result =
            $stmt->get_result();


        $categoryData = [];


        while (
            $row = $result->fetch_assoc()
        ) {

            $categoryData[] = $row;

        }


        // ---------------------------------------------
        // BRANCH DATA
        // ---------------------------------------------

        $sqlBranch = "

            SELECT

                COALESCE(
                    b.branch_name,
                    'Unknown'
                ) AS branch_name,

                COUNT(*) AS total

            FROM
                `branch_asset_portal_csv___asset_data` a

            LEFT JOIN
                branch_record b
                ON a.branch_id = b.branch_id

            $where

            GROUP BY
                a.branch_id,
                b.branch_name

            ORDER BY
                total DESC

        ";


        $stmt =
            $conn->prepare($sqlBranch);


        $stmt->bind_param(
            $types,
            ...$params
        );


        $stmt->execute();


        $result =
            $stmt->get_result();


        $branchData = [];


        while (
            $row = $result->fetch_assoc()
        ) {

            $branchData[] = $row;

        }


        // ---------------------------------------------
        // DETAIL DATA
        // ---------------------------------------------

        $sqlDetails = "
    SELECT
        a.asset_id,
        a.asset_code,
        a.category_id,
        COALESCE(
            c.category_name,
            'Unknown'
        ) AS category_name,
        a.brand,
        a.model,
        a.serial_number,
        a.purchase_date,
        a.warranty,
        a.EOS,
        a.EOL,
        a.branch_id,
        COALESCE(
            b.branch_name,
            'Unknown'
        ) AS branch_name,
        a.status,
        a.last_updated,
        a.custodian,
        a.purpose,
        a.operating_system,
        a.vendor,
        a.monitor_sl,
        a.cost,
        a.remarks
    FROM
        `branch_asset_portal_csv___asset_data` a
    LEFT JOIN
        asset_info c
        ON a.category_id = c.category_id
    LEFT JOIN
        branch_record b
        ON a.branch_id = b.branch_id
    $where
    ORDER BY
        a.asset_id DESC
";


        $stmt =
            $conn->prepare($sqlDetails);


        $stmt->bind_param(
            $types,
            ...$params
        );


        $stmt->execute();


        $result =
            $stmt->get_result();


        $details = [];


        while (
            $row = $result->fetch_assoc()
        ) {

            $details[] = $row;

        }


        // ---------------------------------------------
        // SAVE REPORT
        // ---------------------------------------------

        saveReport(
            $conn,
            $branchId,
            "ASSET",
            $fromDate,
            $toDate,
            "Asset Summary Report"
        );


        echo json_encode([

            "success" => true,

            "report_type" =>
                "asset_summary",

            "stats" => [
                "total_assets" =>
                    (int)($stats["total_assets"] ?? 0),

                "active_assets" =>
                    (int)($stats["active_assets"] ?? 0),

                "returned_assets" =>
                    (int)($stats["returned_assets"] ?? 0),

                "warranty_assets" =>
                    (int)($stats["warranty_assets"] ?? 0)
            ],

            "category_data" =>
                $categoryData,

            "branch_data" =>
                $branchData,

            "details" =>
                $details

        ]);

        exit;
    }


    // =================================================
    // RETURN REQUEST REPORT
    // =================================================

    if ($reportType === "return_requests") {


        $where = "
            WHERE rr.request_date >= ?
            AND rr.request_date <= ?
        ";


        $types = "ss";

        $params = [
            $fromDate,
            $toDate
        ];


        if ($branchId !== "") {

            $where .= "
                AND rr.branch_id = ?
            ";

            $types .= "i";

            $params[] =
                (int)$branchId;

        }


        // ---------------------------------------------
        // STATS
        // ---------------------------------------------

        $sqlStats = "

            SELECT

                COUNT(*) AS total_requests,

                SUM(
                    CASE
                        WHEN LOWER(rr.status) = 'pending'
                        THEN 1
                        ELSE 0
                    END
                ) AS pending,

                SUM(
                    CASE
                        WHEN LOWER(rr.status) = 'approved'
                        THEN 1
                        ELSE 0
                    END
                ) AS approved,

                SUM(
                    CASE
                        WHEN LOWER(rr.status) = 'rejected'
                        THEN 1
                        ELSE 0
                    END
                ) AS rejected

            FROM request_record rr

            $where

        ";


        $stmt =
            $conn->prepare($sqlStats);


        $stmt->bind_param(
            $types,
            ...$params
        );


        $stmt->execute();


        $stats =
            $stmt->get_result()
                 ->fetch_assoc();


        // ---------------------------------------------
        // DETAIL
        // ---------------------------------------------

        $sqlDetails = "

            SELECT

                rr.request_id,

                a.asset_code,

                COALESCE(
                    b.branch_name,
                    'Unknown'
                ) AS branch_name,

                rr.request_date,

                rr.status,

                rr.reason

            FROM request_record rr

            LEFT JOIN
                `branch_asset_portal_csv___asset_data` a
                ON rr.asset_id = a.asset_id

            LEFT JOIN
                branch_record b
                ON rr.branch_id = b.branch_id

            $where

            ORDER BY
                rr.request_id DESC

        ";


        $stmt =
            $conn->prepare($sqlDetails);


        $stmt->bind_param(
            $types,
            ...$params
        );


        $stmt->execute();


        $result =
            $stmt->get_result();


        $details = [];


        while (
            $row = $result->fetch_assoc()
        ) {

            $details[] = $row;

        }


        // ---------------------------------------------
        // SAVE REPORT
        // ---------------------------------------------

        saveReport(
            $conn,
            $branchId,
            "RETURN",
            $fromDate,
            $toDate,
            "Return Requests Report"
        );


        echo json_encode([

            "success" => true,

            "report_type" =>
                "return_requests",

            "stats" => [

                "total_requests" =>
                    (int)($stats["total_requests"] ?? 0),

                "pending" =>
                    (int)($stats["pending"] ?? 0),

                "approved" =>
                    (int)($stats["approved"] ?? 0),

                "rejected" =>
                    (int)($stats["rejected"] ?? 0)

            ],

            "category_data" => [],

            "branch_data" => [],

            "details" =>
                $details

        ]);

        exit;

    }


    // =================================================
    // WARRANTY EXPIRY
    // =================================================

    if ($reportType === "warranty_expiry") {


        $where = "
            WHERE a.purchase_date >= ?
            AND a.purchase_date <= ?
        ";


        $types = "ss";

        $params = [
            $fromDate,
            $toDate
        ];


        if ($branchId !== "") {

            $where .= "
                AND a.branch_id = ?
            ";

            $types .= "i";

            $params[] =
                (int)$branchId;

        }


        $sql = "

            SELECT

                a.asset_code,

                COALESCE(
                    c.category_name,
                    'Unknown'
                ) AS category_name,

                a.brand,

                a.purchase_date,

                a.warranty,

                COALESCE(
                    b.branch_name,
                    'Unknown'
                ) AS branch_name

            FROM
                `branch_asset_portal_csv___asset_data` a

            LEFT JOIN
                asset_info c
                ON a.category_id = c.category_id

            LEFT JOIN
                branch_record b
                ON a.branch_id = b.branch_id

            $where

            AND a.warranty IS NOT NULL
            AND a.warranty <> ''

            ORDER BY
                a.purchase_date DESC

        ";


        $stmt =
            $conn->prepare($sql);


        $stmt->bind_param(
            $types,
            ...$params
        );


        $stmt->execute();


        $result =
            $stmt->get_result();


        $details = [];


        $expired = 0;
        $expiringSoon = 0;
        $valid = 0;


        while (
            $row = $result->fetch_assoc()
        ) {

            $details[] = $row;


            $expiryDate =
                calculateWarrantyExpiry(
                    $row["purchase_date"],
                    $row["warranty"]
                );


            if ($expiryDate !== null) {

                $today =
                    new DateTime();


                $expiry =
                    new DateTime($expiryDate);


                $days =
                    (int)$today
                        ->diff($expiry)
                        ->format("%r%a");


                if ($days < 0) {

                    $expired++;

                }
                elseif ($days <= 90) {

                    $expiringSoon++;

                }
                else {

                    $valid++;

                }

            }
            else {

                $valid++;

            }

        }


        $total =
            count($details);


        // ---------------------------------------------
        // SAVE REPORT
        // ---------------------------------------------

        saveReport(
            $conn,
            $branchId,
            "WARRANTY",
            $fromDate,
            $toDate,
            "Warranty Expiry Report"
        );


        echo json_encode([

            "success" => true,

            "report_type" =>
                "warranty_expiry",

            "stats" => [

                "total_assets" =>
                    $total,

                "expiring_soon" =>
                    $expiringSoon,

                "valid" =>
                    $valid,

                "expired" =>
                    $expired

            ],

            "category_data" => [],

            "branch_data" => [],

            "details" =>
                $details

        ]);

        exit;

    }


    // =================================================
    // INVALID REPORT TYPE
    // =================================================

    echo json_encode([

        "success" => false,

        "message" =>
            "Invalid report type."

    ]);

    exit;

}


// =====================================================
// UNKNOWN ACTION
// =====================================================

echo json_encode([

    "success" => false,

    "message" =>
        "Invalid action."

]);


// =====================================================
// SAVE REPORT FUNCTION
// =====================================================

function saveReport(
    $conn,
    $branchId,
    $reportType,
    $fromDate,
    $toDate,
    $remarks
) {

    

    $result =
        $conn->query(
            "SELECT COALESCE(MAX(report_id),0) + 1
             AS next_id
             FROM report"
        );


    $row =
        $result->fetch_assoc();


    $reportId =
        (int)$row["next_id"];


    $branchValue =
        ($branchId === "")
        ? null
        : (int)$branchId;


    $generatedBy = null;


    $generatedAt =
        date("Y-m-d H:i:s");


    $sql = "

        INSERT INTO report
        (
            report_id,
            branch_id,
            generated_by,
            report_type,
            period_start,
            period_end,
            generated_at,
            remarks
        )

        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?
        )

    ";


    $stmt =
        $conn->prepare($sql);


    $stmt->bind_param(
        "iiisssss",
        $reportId,
        $branchValue,
        $generatedBy,
        $reportType,
        $fromDate,
        $toDate,
        $generatedAt,
        $remarks
    );


    $stmt->execute();

}


// =====================================================
// WARRANTY CALCULATION
// =====================================================

function calculateWarrantyExpiry(
    $purchaseDate,
    $warranty
) {

    if (
        empty($purchaseDate) ||
        empty($warranty)
    ) {

        return null;

    }


    try {

        $date =
            new DateTime($purchaseDate);

    }
    catch (Exception $e) {

        return null;

    }


    $warranty =
        strtolower(
            trim($warranty)
        );


    /*
       Examples supported:

       1 year
       2 year
       1 years
       6 month
       12 month
       24 month
    */


    if (
        preg_match(
            '/(\d+)\s*year/',
            $warranty,
            $matches
        )
    ) {

        $years =
            (int)$matches[1];


        $date->modify(
            "+" . $years . " year"
        );


        return $date->format(
            "Y-m-d"
        );

    }


    if (
        preg_match(
            '/(\d+)\s*month/',
            $warranty,
            $matches
        )
    ) {

        $months =
            (int)$matches[1];


        $date->modify(
            "+" . $months . " month"
        );


        return $date->format(
            "Y-m-d"
        );

    }


    return null;

}

?>