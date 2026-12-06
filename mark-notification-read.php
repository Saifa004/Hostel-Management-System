
<?php
session_start();

require_once "db.php";

header("Content-Type: application/json; charset=UTF-8");

// Accept POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);

    exit();
}

// Identify which portal is requesting the update
$portal = $_POST["portal"] ?? "";

if ($portal === "Admin") {

    if (!isset($_SESSION["admin_id"])) {

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Admin login required."
        ]);

        exit();
    }

    $recipient_type = "Admin";
    $recipient_id = $_SESSION["admin_id"];

} elseif ($portal === "Student") {

    if (!isset($_SESSION["student_id"])) {

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Student login required."
        ]);

        exit();
    }

    $recipient_type = "Student";
    $recipient_id = $_SESSION["student_id"];

} else {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid portal."
    ]);

    exit();
}

// Get notification ID
$notification_id = filter_input(
    INPUT_POST,
    "notification_id",
    FILTER_VALIDATE_INT
);

if (!$notification_id || $notification_id < 1) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid notification ID."
    ]);

    exit();
}

// Mark only the selected portal's notification as read
$sql = "UPDATE notification
        SET Is_Read = 1
        WHERE Notification_ID = ?
        AND Recipient_Type = ?
        AND Recipient_ID = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to update notification."
    ]);

    exit();
}

$stmt->bind_param(
    "iss",
    $notification_id,
    $recipient_type,
    $recipient_id
);

$success = $stmt->execute();

$stmt->close();
$conn->close();

echo json_encode([
    "success" => $success,
    "message" => $success
        ? "Notification marked as read."
        : "Unable to mark notification as read."
]);

?>  
