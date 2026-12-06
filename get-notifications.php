
<?php
session_start();

require_once "db.php";

header("Content-Type: application/json; charset=UTF-8");

// Identify which portal is requesting notifications
$portal = $_GET["portal"] ?? "";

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

// Retrieve the latest 20 notifications
$sql = "SELECT
            Notification_ID,
            Notification_Title,
            Notification_Message,
            Related_Link,
            Is_Read,
            Created_At
        FROM notification
        WHERE Recipient_Type = ?
        AND Recipient_ID = ?
        ORDER BY Created_At DESC
        LIMIT 20";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve notifications."
    ]);

    exit();
}

$stmt->bind_param("ss", $recipient_type, $recipient_id);

$stmt->execute();

$result = $stmt->get_result();

$notifications = [];

while ($row = $result->fetch_assoc()) {

    $row["Notification_ID"] = (int) $row["Notification_ID"];
    $row["Is_Read"] = (int) $row["Is_Read"];

    $notifications[] = $row;
}

$stmt->close();

// Count unread notifications
$count_sql = "SELECT COUNT(*) AS unread_count
              FROM notification
              WHERE Recipient_Type = ?
              AND Recipient_ID = ?
              AND Is_Read = 0";

$count_stmt = $conn->prepare($count_sql);

if (!$count_stmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to count notifications."
    ]);

    exit();
}

$count_stmt->bind_param("ss", $recipient_type, $recipient_id);

$count_stmt->execute();

$count_result = $count_stmt->get_result();

$count_row = $count_result->fetch_assoc();

$unread_count = (int) $count_row["unread_count"];

$count_stmt->close();

$conn->close();

// Return notification information
echo json_encode([
    "success" => true,
    "notifications" => $notifications,
    "unread_count" => $unread_count
]);

?>
