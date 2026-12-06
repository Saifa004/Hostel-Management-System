<?php
session_start();

$portal = $_GET["portal"] ?? "";

// Log out only the Admin Portal
if ($portal === "admin") {

    unset($_SESSION["admin_id"]);
    unset($_SESSION["admin_name"]);

}
// Log out only the Student Portal
elseif ($portal === "student") {

    unset($_SESSION["student_id"]);
    unset($_SESSION["student_name"]);

}

// Redirect to homepage
header("Location: index.html");
exit();
?>