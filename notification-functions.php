<?php

// Create a notification for a student or admin
function createNotification($conn, $recipient_type, $recipient_id, $title, $message, $link = null)
{
    $sql = "INSERT INTO notification
            (Recipient_Type, Recipient_ID, Notification_Title,
             Notification_Message, Related_Link)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param(
        "sssss",
        $recipient_type,
        $recipient_id,
        $title,
        $message,
        $link
    );

    $result = $stmt->execute();

    $stmt->close();

    return $result;
}
?> 