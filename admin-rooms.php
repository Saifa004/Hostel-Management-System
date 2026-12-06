<?php 
session_start();

// Check whether admin is logged in
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin-login.php");
    exit();
}

require_once "db.php";
require_once "notification-functions.php";

$message = "";
$message_type = "";

// Generate CSRF token
if (empty($_SESSION["room_csrf_token"])) {
    $_SESSION["room_csrf_token"] = bin2hex(random_bytes(32));
}

// Retrieve feedback message
if (isset($_SESSION["room_change_message"])) {
    $message = $_SESSION["room_change_message"];
    $message_type = $_SESSION["room_change_type"];

    unset($_SESSION["room_change_message"]);
    unset($_SESSION["room_change_type"]);
}

// Handle room change
if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["change_room"])) {

    $transaction_started = false;

    try {

        // Verify CSRF token
        if (
            !isset($_POST["csrf_token"]) ||
            !hash_equals(
                $_SESSION["room_csrf_token"],
                $_POST["csrf_token"]
            )
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        $allocation_id = filter_var(
            $_POST["allocation_id"] ?? "",
            FILTER_VALIDATE_INT
        );

        $new_room_id = trim($_POST["new_room_id"] ?? "");
        $reason = trim($_POST["change_reason"] ?? "");

        if (!$allocation_id || $new_room_id === "") {
            throw new Exception("Please select a valid student and new room.");
        }

        // Reason is optional
        $reason = ($reason === "") ? null : $reason;

        // Start database transaction
        $conn->begin_transaction();
        $transaction_started = true;

        // Get and lock the student's active allocation
        $allocation_stmt = $conn->prepare(
            "SELECT Student_ID, Room_ID
             FROM allocation
             WHERE Allocation_ID = ?
             AND Allocation_Status = 'Active'
             FOR UPDATE"
        );

        $allocation_stmt->bind_param("i", $allocation_id);
        $allocation_stmt->execute();

        $allocation_stmt->bind_result(
            $student_id,
            $old_room_id
        );

        $allocation_found = $allocation_stmt->fetch();
        $allocation_stmt->close();

        if (!$allocation_found) {
            throw new Exception("Active student allocation not found.");
        }

        // Prevent selecting the same room
        if ((string)$old_room_id === (string)$new_room_id) {
            throw new Exception("Please select a different room.");
        }

        // Lock and check the new room
        $new_room_stmt = $conn->prepare(
            "SELECT Room_Number, Available_Seats
             FROM room
             WHERE Room_ID = ?
             FOR UPDATE"
        );

        $new_room_stmt->bind_param("s", $new_room_id);
        $new_room_stmt->execute();

        $new_room_stmt->bind_result(
            $new_room_number,
            $new_room_available
        );

        $new_room_found = $new_room_stmt->fetch();
        $new_room_stmt->close();

        if (!$new_room_found) {
            throw new Exception("Selected room was not found.");
        }

        if ((int)$new_room_available <= 0) {
            throw new Exception("The selected room has no available seats.");
        }

        // Mark the old allocation as inactive
        $old_allocation_stmt = $conn->prepare(
            "UPDATE allocation
             SET Allocation_Status = 'Inactive'
             WHERE Allocation_ID = ?
             AND Allocation_Status = 'Active'"
        );

        $old_allocation_stmt->bind_param("i", $allocation_id);
        $old_allocation_stmt->execute();

        if ($old_allocation_stmt->affected_rows !== 1) {
            $old_allocation_stmt->close();
            throw new Exception("Could not update the old allocation.");
        }

        $old_allocation_stmt->close();

        // Increase available seats in the old room
        $old_room_stmt = $conn->prepare(
            "UPDATE room
             SET Current_Student = Current_Student - 1,
                 Available_Seats = Available_Seats + 1
             WHERE Room_ID = ?
             AND Current_Student > 0"
        );

        $old_room_stmt->bind_param("s", $old_room_id);
        $old_room_stmt->execute();

        if ($old_room_stmt->affected_rows !== 1) {
            $old_room_stmt->close();
            throw new Exception("Could not update the old room's seat count.");
        }

        $old_room_stmt->close();

        // Decrease available seats in the new room
        $new_room_update = $conn->prepare(
            "UPDATE room
             SET Current_Student = Current_Student + 1,
                 Available_Seats = Available_Seats - 1
             WHERE Room_ID = ?
             AND Available_Seats > 0"
        );

        $new_room_update->bind_param("s", $new_room_id);
        $new_room_update->execute();

        if ($new_room_update->affected_rows !== 1) {
            $new_room_update->close();
            throw new Exception("Could not update the new room's seat count.");
        }

        $new_room_update->close();

        // Create new active allocation
        $insert_stmt = $conn->prepare(
            "INSERT INTO allocation
                (Student_ID, Room_ID, Allocation_Date,
                 Allocation_Status, Change_Reason)
             VALUES (?, ?, CURDATE(), 'Active', ?)"
        );

        $insert_stmt->bind_param(
            "sss",
            $student_id,
            $new_room_id,
            $reason
        );

        $insert_stmt->execute();
        $insert_stmt->close();

        // Save all room changes together
        $conn->commit();
        $transaction_started = false;

        // Send notification to the student
        try {

            $notification_message =
                "Your room allocation has been changed to Room " .
                $new_room_number .
                " by the Admin.";

            createNotification(
                $conn,
                "Student",
                $student_id,
                "Room Allocation Updated",
                $notification_message,
                "student-room.php"
            );

            $_SESSION["room_change_message"] =
                "Student room allocation updated successfully.";

        } catch (Throwable $notification_error) {

            // Room change is already saved
            $_SESSION["room_change_message"] =
                "Room updated successfully, but the student notification could not be sent.";

        }

        $_SESSION["room_change_type"] = "success";

    } catch (Throwable $e) {

        // Undo changes if an error occurs before commit
        if ($transaction_started) {
            try {
                $conn->rollback();
            } catch (Throwable $rollback_error) {
                // Rollback error handling
            }
        }

        $_SESSION["room_change_message"] = $e->getMessage();
        $_SESSION["room_change_type"] = "error";
    }

    header("Location: admin-rooms.php");
    exit();
}

// Retrieve all room records
$room_sql = "SELECT
                Room_ID,
                Room_Number,
                Floor,
                Room_Capacity,
                Current_Student,
                Available_Seats
             FROM room
             ORDER BY Room_ID";

$room_result = $conn->query($room_sql);

if (!$room_result) {
    die("Error retrieving room records: " . $conn->error);
}

// Retrieve rooms with available seats
$available_rooms_sql = "
    SELECT Room_ID, Room_Number, Available_Seats
    FROM room
    WHERE Available_Seats > 0
    ORDER BY Room_ID
";

$available_rooms_result = $conn->query($available_rooms_sql);

if (!$available_rooms_result) {
    die("Error retrieving available rooms: " . $conn->error);
}

$available_rooms = [];

while ($available_room = $available_rooms_result->fetch_assoc()) {
    $available_rooms[] = $available_room;
}

// Retrieve active student allocation details
$allocation_sql = "SELECT
                       a.Allocation_ID,
                       a.Student_ID,
                       s.Student_Name,
                       r.Room_ID,
                       r.Room_Number,
                       r.Floor,
                       a.Allocation_Date,
                       a.Allocation_Status
                   FROM allocation a
                   INNER JOIN student s
                       ON a.Student_ID = s.Student_ID
                   INNER JOIN room r
                       ON a.Room_ID = r.Room_ID
                   WHERE a.Allocation_Status = 'Active'
                   ORDER BY r.Room_ID, s.Student_ID";

$allocation_result = $conn->query($allocation_sql);

if (!$allocation_result) {
    die("Error retrieving allocation details: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Room / Seat Allocation | Hostel Management System</title>

    <link rel="stylesheet" href="css/admin-dashboard.css">

    <style>

        /* Main Page Heading */
        .section-heading {
            color: #185C42;
            font-size: 25px;
            margin-bottom: 15px;
        }

        /* Room Information Container */
        .room-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 20px;
            border: 1px solid #E0E8E2;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }

        .room-container h3 {
            color: #185C42;
            font-size: 19px;
            margin-bottom: 10px;
        }

        .room-container > p {
            color: #555;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        /* Tables */
        .room-table,
        .allocation-table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        .allocation-table {
            min-width: 850px;
        }

        .room-table th,
        .room-table td,
        .allocation-table th,
        .allocation-table td {
            padding: 14px 12px;
            text-align: center;
            border-bottom: 1px solid #E0E8E2;
        }

        .room-table th,
        .allocation-table th {
            background-color: #185C42;
            color: white;
            font-weight: bold;
            white-space: nowrap;
        }

        .room-table tbody tr:nth-child(even),
        .allocation-table tbody tr:nth-child(even) {
            background-color: #F5F8F6;
        }

        .room-table tbody tr:hover,
        .allocation-table tbody tr:hover {
            background-color: #EAF2ED;
        }

        .room-table td,
        .allocation-table td {
            color: #333;
        }

        /* Available and Full Seats */
        .available {
            color: #185C42 !important;
            font-weight: bold;
        }

        .full {
            color: #B83232 !important;
            font-weight: bold;
        }

        /* Active Allocation Status */
        .allocation-status {
            color: #185C42 !important;
            font-weight: bold;
        }

        /* Change Room Button */
        .change-room-btn {
            background: #185C42;
            color: white;
            border: none;
            padding: 8px 13px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            font-family: Arial, sans-serif;
            white-space: nowrap;
        }

        .change-room-btn:hover {
            background: #124A35;
        }

        .change-room-btn:disabled {
            background: #AAB5AE;
            cursor: not-allowed;
        }

        /* Popup Overlay */
        .popup-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 9998;
            padding: 20px;
        }

        .popup-overlay.show {
            display: flex;
        }

        /* Popup Box */
        .popup-box {
            background: #FFFFFF;
            width: 100%;
            max-width: 470px;
            padding: 28px;
            border-radius: 9px;
            border: 1px solid #E0E8E2;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            max-height: 90vh;
            overflow-y: auto;
        }

        .popup-box h2 {
            color: #185C42;
            font-size: 21px;
            margin: 0 0 20px;
        }

        .popup-field {
            margin-bottom: 15px;
        }

        .popup-field label {
            display: block;
            color: #333;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .popup-value {
            background: #F5F8F6;
            border: 1px solid #E0E8E2;
            border-radius: 5px;
            padding: 10px 12px;
            color: #333;
            font-size: 14px;
        }

        .popup-field select,
        .popup-field textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #C9D5CC;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            box-sizing: border-box;
        }

        .popup-field textarea {
            min-height: 75px;
            resize: vertical;
        }

        .optional-label {
            color: #777;
            font-size: 12px;
            font-weight: normal;
        }

        .popup-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 22px;
        }

        .popup-buttons button {
            padding: 10px 19px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: Arial, sans-serif;
        }

        .cancel-popup {
            background: #FFFFFF;
            color: #444;
            border: 1px solid #C9CED4;
        }

        .cancel-popup:hover {
            background: #F3F4F6;
        }

        .confirm-popup {
            background: #185C42;
            color: #FFFFFF;
            border: 1px solid #185C42;
        }

        .confirm-popup:hover {
            background: #124A35;
        }

        /* Success and Error Messages */
        .room-message {
            padding: 12px 15px;
            margin: 15px 0;
            border-radius: 5px;
            font-size: 14px;
        }

        .room-message.success {
            background: #E8F5EC;
            color: #185C42;
            border: 1px solid #B9DDC4;
        }

        .room-message.error {
            background: #FCECEC;
            color: #B83232;
            border: 1px solid #E8BABA;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 25px;
            color: #666;
            background-color: #F5F8F6;
            font-size: 14px;
        }

        /* Back Link */
        .back-link {
            display: inline-block;
            margin-top: 22px;
            text-decoration: none;
            color: #185C42;
            font-size: 14px;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        /* Logout Confirmation */
        .logout-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            justify-content: center;
            align-items: center;
            z-index: 9999;
            padding: 20px;
        }

        .logout-overlay.show {
            display: flex;
        }

        .logout-confirmation-box {
            background: #FFFFFF;
            width: 100%;
            max-width: 500px;
            padding: 30px 32px;
            border: 1px solid #E0E6ED;
            border-radius: 8px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
        }

        .logout-confirmation-box h2 {
            color: #D93025;
            font-size: 22px;
            margin: 0 0 14px;
        }

        .logout-confirmation-box p {
            color: #444444;
            font-size: 15px;
            line-height: 1.6;
            margin: 0 0 25px;
        }

        .logout-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .logout-buttons button {
            padding: 10px 22px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: Arial, sans-serif;
        }

        .cancel-logout {
            background: #FFFFFF;
            color: #444444;
            border: 1px solid #C9CED4;
        }

        .cancel-logout:hover {
            background: #F3F4F6;
        }

        .confirm-logout {
            background: #D93025;
            color: #FFFFFF;
            border: 1px solid #D93025;
        }

        .confirm-logout:hover {
            background: #B9251C;
            border-color: #B9251C;
        }

        .confirm-logout:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .room-container {
                padding: 18px;
            }

            .popup-box {
                padding: 23px;
            }

            .logout-confirmation-box {
                padding: 25px 22px;
            }
        }

    </style>

</head>

<body class="admin-theme">

    <!-- Header -->
    <header>
        <h1>Hostel Management System</h1>
        <p>Admin Portal</p>
    </header>

    <!-- Dashboard Layout -->
    <main class="dashboard">

        <!-- Sidebar -->
        <aside class="sidebar">

            <h3>Admin Menu</h3>

            <a href="admin-dashboard.php">
                <span class="menu-icon">⌂</span>
                Dashboard
            </a>

            <a href="admin-students.php">
                <span class="menu-icon">👤</span>
                Manage Students
            </a>

            <a href="admin-application.php">
                <span class="menu-icon">📝</span>
                Hostel Applications
            </a>

            <a href="admin-rooms.php"
               class="active"
               aria-current="page"
               style="border-left: 4px solid #D9AD45 !important;">
                <span class="menu-icon">🏠</span>
                Room / Seat Allocation
            </a>

            <a href="admin-payments.php">
                <span class="menu-icon">💳</span>
                Payment Records
            </a>

            <a href="admin-notices.php">
                <span class="menu-icon">🔔</span>
                Manage Notices
            </a>

            <a href="#" class="logout-link" id="logoutLink">
                <span class="menu-icon">↪</span>
                Logout
            </a>

        </aside>

        <!-- Main Content -->
        <section class="content">

            <h2 class="section-heading">
                Room / Seat Allocation
            </h2>

            <!-- Feedback Message -->
            <?php if ($message !== ""): ?>
                <div class="room-message <?php echo htmlspecialchars($message_type, ENT_QUOTES, "UTF-8"); ?>">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <!-- Room Information -->
            <div class="room-container">

                <h3>Hostel Room Information</h3>

                <p>
                    View room capacity, occupied seats, and available seats.
                </p>

                <table class="room-table">

                    <thead>
                        <tr>
                            <th>Room ID</th>
                            <th>Room Number</th>
                            <th>Floor</th>
                            <th>Room Capacity</th>
                            <th>Occupied Seats</th>
                            <th>Available Seats</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($room_result->num_rows > 0): ?>

                            <?php while ($room = $room_result->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars($room["Room_ID"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($room["Room_Number"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($room["Floor"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($room["Room_Capacity"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($room["Current_Student"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td class="<?php echo ((int)$room["Available_Seats"] > 0) ? 'available' : 'full'; ?>">
                                        <?php echo htmlspecialchars($room["Available_Seats"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty-state">
                                    No room records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- Student Allocation Details -->
            <div class="room-container">

                <h3>Student Room Allocation Details</h3>

                <p>
                    View which students have been allocated to each room.
                </p>

                <table class="allocation-table">

                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Room ID</th>
                            <th>Room Number</th>
                            <th>Floor</th>
                            <th>Allocation Date</th>
                            <th>Allocation Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($allocation_result->num_rows > 0): ?>

                            <?php while ($allocation = $allocation_result->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars($allocation["Student_ID"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($allocation["Student_Name"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($allocation["Room_ID"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($allocation["Room_Number"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($allocation["Floor"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($allocation["Allocation_Date"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td class="allocation-status">
                                        <?php echo htmlspecialchars($allocation["Allocation_Status"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <button
                                            type="button"
                                            class="change-room-btn"
                                            data-allocation-id="<?php echo (int)$allocation["Allocation_ID"]; ?>"
                                            data-student-id="<?php echo htmlspecialchars($allocation["Student_ID"], ENT_QUOTES, "UTF-8"); ?>"
                                            data-student-name="<?php echo htmlspecialchars($allocation["Student_Name"], ENT_QUOTES, "UTF-8"); ?>"
                                            data-current-room="<?php echo htmlspecialchars($allocation["Room_Number"], ENT_QUOTES, "UTF-8"); ?>"
                                            data-current-room-id="<?php echo htmlspecialchars($allocation["Room_ID"], ENT_QUOTES, "UTF-8"); ?>"
                                            <?php echo empty($available_rooms) ? "disabled" : ""; ?>>
                                            Change Room
                                        </button>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="empty-state">
                                    No active room allocations found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- Back to Dashboard -->
            <a href="admin-dashboard.php" class="back-link">
                ← Back to Dashboard
            </a>

        </section>

    </main>

    <!-- Change Room Popup -->
    <div class="popup-overlay" id="changeRoomOverlay">

        <div class="popup-box"
             role="dialog"
             aria-modal="true"
             aria-labelledby="changeRoomTitle">

            <h2 id="changeRoomTitle">Change Student Room</h2>

            <form id="changeRoomForm" method="POST">

                <input type="hidden" name="change_room" value="1">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["room_csrf_token"], ENT_QUOTES, "UTF-8"); ?>">

                <input
                    type="hidden"
                    name="allocation_id"
                    id="allocationId">

                <div class="popup-field">
                    <label>Student ID</label>
                    <div class="popup-value" id="popupStudentId"></div>
                </div>

                <div class="popup-field">
                    <label>Student Name</label>
                    <div class="popup-value" id="popupStudentName"></div>
                </div>

                <div class="popup-field">
                    <label>Current Room</label>
                    <div class="popup-value" id="popupCurrentRoom"></div>
                </div>

                <div class="popup-field">
                    <label for="newRoomId">Select New Room</label>

                    <select name="new_room_id" id="newRoomId" required>

                        <option value="">-- Select Available Room --</option>

                        <?php foreach ($available_rooms as $available_room): ?>

                            <option value="<?php echo htmlspecialchars($available_room["Room_ID"], ENT_QUOTES, "UTF-8"); ?>">
                                <?php
                                echo htmlspecialchars(
                                    $available_room["Room_Number"] .
                                    " (" . $available_room["Available_Seats"] .
                                    " seats available)",
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="popup-field">
                    <label for="changeReason">
                        Reason for Change
                        <span class="optional-label">(Optional)</span>
                    </label>

                    <textarea
                        name="change_reason"
                        id="changeReason"
                        placeholder="Enter reason if needed..."></textarea>
                </div>

                <div class="popup-buttons">

                    <button
                        type="button"
                        class="cancel-popup"
                        id="cancelChangeRoom">
                        Cancel
                    </button>

                    <button
                        type="button"
                        class="confirm-popup"
                        id="openRoomConfirmation">
                        Update Room
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- Room Change Confirmation Popup -->
    <div class="popup-overlay" id="roomConfirmationOverlay">

        <div class="popup-box"
             role="dialog"
             aria-modal="true"
             aria-labelledby="roomConfirmationTitle">

            <h2 id="roomConfirmationTitle">Confirm Room Change</h2>

            <p style="color:#444; font-size:14px; line-height:1.7;">
                Are you sure you want to change this student's room?
            </p>

            <div class="popup-field">
                <label>Student</label>
                <div class="popup-value" id="confirmStudent"></div>
            </div>

            <div class="popup-field">
                <label>Current Room</label>
                <div class="popup-value" id="confirmOldRoom"></div>
            </div>

            <div class="popup-field">
                <label>New Room</label>
                <div class="popup-value" id="confirmNewRoom"></div>
            </div>

            <div class="popup-buttons">

                <button
                    type="button"
                    class="cancel-popup"
                    id="cancelRoomConfirmation">
                    Cancel
                </button>

                <button
                    type="button"
                    class="confirm-popup"
                    id="confirmRoomChange">
                    Confirm
                </button>

            </div>

        </div>

    </div>

    <!-- Logout Confirmation Box -->
    <div class="logout-overlay" id="logoutOverlay">

        <div
            class="logout-confirmation-box"
            role="dialog"
            aria-modal="true"
            aria-labelledby="logoutTitle"
            aria-describedby="logoutMessage">

            <h2 id="logoutTitle">Confirm Logout</h2>

            <p id="logoutMessage">
                Are you sure you want to log out of your Admin Portal?
            </p>

            <div class="logout-buttons">

                <button
                    type="button"
                    class="cancel-logout"
                    id="cancelLogout">
                    Cancel
                </button>

                <button
                    type="button"
                    class="confirm-logout"
                    id="confirmLogout">
                    Confirm
                </button>

            </div>

        </div>

    </div>

    <!-- JavaScript -->
    <script>

        // Change Room Popup
        const changeRoomButtons = document.querySelectorAll(".change-room-btn");

        const changeRoomOverlay = document.getElementById("changeRoomOverlay");
        const roomConfirmationOverlay = document.getElementById("roomConfirmationOverlay");

        const changeRoomForm = document.getElementById("changeRoomForm");

        const allocationId = document.getElementById("allocationId");
        const popupStudentId = document.getElementById("popupStudentId");
        const popupStudentName = document.getElementById("popupStudentName");
        const popupCurrentRoom = document.getElementById("popupCurrentRoom");

        const newRoomId = document.getElementById("newRoomId");
        const changeReason = document.getElementById("changeReason");

        const openRoomConfirmation = document.getElementById("openRoomConfirmation");
        const cancelChangeRoom = document.getElementById("cancelChangeRoom");

        const confirmStudent = document.getElementById("confirmStudent");
        const confirmOldRoom = document.getElementById("confirmOldRoom");
        const confirmNewRoom = document.getElementById("confirmNewRoom");

        const cancelRoomConfirmation = document.getElementById("cancelRoomConfirmation");
        const confirmRoomChange = document.getElementById("confirmRoomChange");

        // Open Change Room Popup
        changeRoomButtons.forEach(function(button) {

            button.addEventListener("click", function() {

                allocationId.value = button.dataset.allocationId;

                popupStudentId.textContent = button.dataset.studentId;
                popupStudentName.textContent = button.dataset.studentName;
                popupCurrentRoom.textContent = button.dataset.currentRoom;

                newRoomId.value = "";
                changeReason.value = "";

                // Disable the student's current room
                Array.from(newRoomId.options).forEach(function(option) {
                    option.disabled =
                        option.value === button.dataset.currentRoomId;
                });

                changeRoomOverlay.classList.add("show");
                newRoomId.focus();

            });

        });

        // Cancel Change Room
        cancelChangeRoom.addEventListener("click", function() {
            changeRoomOverlay.classList.remove("show");
        });

        // Open Confirmation Popup
        openRoomConfirmation.addEventListener("click", function() {

            if (!changeRoomForm.reportValidity()) {
                return;
            }

            if (!newRoomId.value) {
                newRoomId.focus();
                return;
            }

            const selectedOption = newRoomId.options[newRoomId.selectedIndex];

            confirmStudent.textContent =
                popupStudentName.textContent +
                " (" + popupStudentId.textContent + ")";

            confirmOldRoom.textContent = popupCurrentRoom.textContent;
            confirmNewRoom.textContent = selectedOption.textContent;

            changeRoomOverlay.classList.remove("show");
            roomConfirmationOverlay.classList.add("show");

        });

        // Cancel Confirmation
        cancelRoomConfirmation.addEventListener("click", function() {
            roomConfirmationOverlay.classList.remove("show");
            changeRoomOverlay.classList.add("show");
        });

        // Confirm Room Change
        confirmRoomChange.addEventListener("click", function() {

            confirmRoomChange.disabled = true;
            confirmRoomChange.textContent = "Updating...";

            changeRoomForm.submit();

        });

        // Close Change Room Popup by clicking outside
        changeRoomOverlay.addEventListener("click", function(event) {

            if (event.target === changeRoomOverlay) {
                changeRoomOverlay.classList.remove("show");
            }

        });

        // Close Confirmation Popup by clicking outside
        roomConfirmationOverlay.addEventListener("click", function(event) {

            if (event.target === roomConfirmationOverlay) {
                roomConfirmationOverlay.classList.remove("show");
                changeRoomOverlay.classList.add("show");
            }

        });


        // Logout Confirmation
        const logoutLink = document.getElementById("logoutLink");
        const logoutOverlay = document.getElementById("logoutOverlay");
        const cancelLogout = document.getElementById("cancelLogout");
        const confirmLogout = document.getElementById("confirmLogout");

        // Open confirmation box
        logoutLink.addEventListener("click", function(event) {

            event.preventDefault();

            logoutOverlay.classList.add("show");
            cancelLogout.focus();

        });

        // Cancel logout
        cancelLogout.addEventListener("click", function() {

            logoutOverlay.classList.remove("show");
            logoutLink.focus();

        });

        // Confirm logout
        confirmLogout.addEventListener("click", function() {

            confirmLogout.disabled = true;
            confirmLogout.textContent = "Logging out...";

            window.location.href = "logout.php?portal=admin";

        });

        // Close when clicking outside the logout box
        logoutOverlay.addEventListener("click", function(event) {

            if (event.target === logoutOverlay) {
                logoutOverlay.classList.remove("show");
                logoutLink.focus();
            }

        });

        // Close popups using Escape key
        document.addEventListener("keydown", function(event) {

            if (event.key === "Escape") {

                if (roomConfirmationOverlay.classList.contains("show")) {

                    roomConfirmationOverlay.classList.remove("show");
                    changeRoomOverlay.classList.add("show");

                } else if (changeRoomOverlay.classList.contains("show")) {

                    changeRoomOverlay.classList.remove("show");

                } else if (logoutOverlay.classList.contains("show")) {

                    logoutOverlay.classList.remove("show");
                    logoutLink.focus();

                }

            }

        });

    </script>

</body>
</html>

<?php
$room_result->free();
$available_rooms_result->free();
$allocation_result->free();
$conn->close();
?>
