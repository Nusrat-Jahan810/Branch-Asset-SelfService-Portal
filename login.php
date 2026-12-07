<?php

session_start();

require_once "connection.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request.");
}

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";
$user_type = trim($_POST["user_type"] ?? "");


if ($username === "" || $password === "" || $user_type === "") {
    die("Please fill in all fields.");
}


/* Find active user */

$sql = "SELECT *
        FROM users
        WHERE username = ?
        AND user_type = ?
        AND status = 'Active'
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("ss", $username, $user_type);

$stmt->execute();

$result = $stmt->get_result();


/* User not found */

if ($result->num_rows === 0) {
    die("User not found or inactive.");
}


$user = $result->fetch_assoc();


/* Check password */

if ($password !== $user["password"]) {
    die("Incorrect password.");
}


/* Save user information */

$_SESSION["user_id"] = $user["user_id"];
$_SESSION["full_name"] = $user["full_name"];
$_SESSION["username"] = $user["username"];
$_SESSION["branch_id"] = $user["branch_id"];
$_SESSION["user_type"] = $user["user_type"];


/* Redirect */

if ($user["user_type"] === "ICT Admin") {

    header("Location: admin_dashboard.html");
    exit;

}


if ($user["user_type"] === "Branch Manager") {

    header("Location: branch_manager_dashboard.html");
    exit;

}

if ($user["user_type"] === "LAN Manager") {
    header("Location: lan_manager_dashboard.php");
    exit;
}
if ($user["user_type"] === "Division Head") {
    header("Location: lan_manager_dashboard.php");
    exit;
}

/* Other roles are not available yet */

die("This user type does not have a dashboard yet.");

?>