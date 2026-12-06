
<?php
session_start();

// Check whether the admin is logged in
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin-login.php");
    exit();
}

require_once "db.php";
require_once "notification-functions.php";

$message = "";
$message_type = "";
$transaction_started = false;

// Handle approval or rejection
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $application_id = (int) ($_POST["application_id"] ?? 0);
    $action = $_POST["action"] ?? "";
    $admin_remarks = trim($_POST["admin_remarks"] ?? "");
    $admin_remarks = substr($admin_remarks, 0, 255);

    try {

        if ($application_id <= 0) {
            throw new Exception("Invalid application ID.");
        }

        // Reject application
        if ($action == "reject") {

            // Get the student ID
            $stmt = $conn->prepare(
                "SELECT Student_ID
                 FROM Application
                 WHERE Application_ID = ?
                 AND Application_Status = 'Pending'"
            );

            $stmt->bind_param("i", $application_id);
            $stmt->execute();

            $application = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$application) {
                throw new Exception(
                    "Application could not be rejected. It may already have been processed."
                );
            }

            $student_id = $application["Student_ID"];

            // Update application status
            $stmt = $conn->prepare(
                "UPDATE Application
                 SET Application_Status = 'Rejected',
                     Admin_Remarks = ?
                 WHERE Application_ID = ?
                 AND Application_Status = 'Pending'"
            );

            $stmt->bind_param("si", $admin_remarks, $application_id);
            $stmt->execute();

            if ($stmt->affected_rows != 1) {
                throw new Exception("Application could not be rejected.");
            }

            $stmt->close();

            // Notify the student
            $notification_message =
                "Your hostel application (Application ID: " .
                $application_id . ") has been rejected.";

            if ($admin_remarks != "") {
                $notification_message .= " Admin Remarks: " . $admin_remarks;
            }

            createNotification(
                $conn,
                "Student",
                $student_id,
                "Hostel Application Rejected",
                $notification_message,
                "student-application-status.php"
            );

            $message = "Application rejected successfully.";
            $message_type = "success";
        }

        // Approve application
        elseif ($action == "approve") {

            $room_id = trim($_POST["room_id"] ?? "");

            if ($room_id == "") {
                throw new Exception("Please select an available room.");
            }

            $conn->begin_transaction();
            $transaction_started = true;

            // Get and lock the application
            $stmt = $conn->prepare(
                "SELECT Student_ID, Application_Type, Application_Status
                 FROM Application
                 WHERE Application_ID = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $application_id);
            $stmt->execute();

            $application = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$application) {
                throw new Exception("Application not found.");
            }

            if ($application["Application_Status"] != "Pending") {
                throw new Exception("This application has already been processed.");
            }

            $student_id = $application["Student_ID"];
            $application_type = $application["Application_Type"];

            // Check and lock the student's current active allocation
            $stmt = $conn->prepare(
                "SELECT Allocation_ID, Room_ID
                 FROM allocation
                 WHERE Student_ID = ?
                 AND Allocation_Status = 'Active'
                 LIMIT 1
                 FOR UPDATE"
            );

            $stmt->bind_param("s", $student_id);
            $stmt->execute();

            $existing_allocation = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // Handle New Accommodation
            if ($application_type == "Accommodation") {

                if ($existing_allocation) {
                    throw new Exception(
                        "This student already has an active room. A room change request is required."
                    );
                }
            }

            // Handle Room Change Request
            elseif ($application_type == "Room Change Request") {

                if (!$existing_allocation) {
                    throw new Exception(
                        "This student does not have an active room allocation."
                    );
                }

                $old_room_id = $existing_allocation["Room_ID"];
                $old_allocation_id = $existing_allocation["Allocation_ID"];

                if ($old_room_id == $room_id) {
                    throw new Exception(
                        "Please select a different room from the student's current room."
                    );
                }

                // Lock the old room
                $stmt = $conn->prepare(
                    "SELECT Room_ID
                     FROM Room
                     WHERE Room_ID = ?
                     FOR UPDATE"
                );

                $stmt->bind_param("s", $old_room_id);
                $stmt->execute();

                $old_room = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$old_room) {
                    throw new Exception("The student's current room was not found.");
                }

            } else {
                throw new Exception("Unknown application type.");
            }

            // Lock and check the selected new room
            $stmt = $conn->prepare(
                "SELECT Available_Seats, Room_Number
                 FROM Room
                 WHERE Room_ID = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("s", $room_id);
            $stmt->execute();

            $room = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$room) {
                throw new Exception("Selected room was not found.");
            }

            if ((int)$room["Available_Seats"] <= 0) {
                throw new Exception("This room has no available seats.");
            }

            $new_room_number = $room["Room_Number"];

            // Release the previous room for a room change
            if ($application_type == "Room Change Request") {

                $stmt = $conn->prepare(
                    "UPDATE allocation
                     SET Allocation_Status = 'Changed'
                     WHERE Allocation_ID = ?
                     AND Allocation_Status = 'Active'"
                );

                $stmt->bind_param("i", $old_allocation_id);
                $stmt->execute();

                if ($stmt->affected_rows != 1) {
                    throw new Exception(
                        "The previous room allocation could not be updated."
                    );
                }

                $stmt->close();

                // Update the previous room's seat count
                $stmt = $conn->prepare(
                    "UPDATE Room
                     SET Current_Student = GREATEST(COALESCE(Current_Student, 0) - 1, 0),
                         Available_Seats = Available_Seats + 1
                     WHERE Room_ID = ?"
                );

                $stmt->bind_param("s", $old_room_id);
                $stmt->execute();

                if ($stmt->affected_rows != 1) {
                    throw new Exception(
                        "The previous room information could not be updated."
                    );
                }

                $stmt->close();
            }

            // Allocate the selected room
            $stmt = $conn->prepare(
                "INSERT INTO allocation
                 (Student_ID, Room_ID, Allocation_Date, Allocation_Status)
                 VALUES (?, ?, CURDATE(), 'Active')"
            );

            $stmt->bind_param("ss", $student_id, $room_id);
            $stmt->execute();
            $stmt->close();

            // Update the new room's occupancy and available seats
            $stmt = $conn->prepare(
                "UPDATE Room
                 SET Current_Student = COALESCE(Current_Student, 0) + 1,
                     Available_Seats = Available_Seats - 1
                 WHERE Room_ID = ?
                 AND Available_Seats > 0"
            );

            $stmt->bind_param("s", $room_id);
            $stmt->execute();

            if ($stmt->affected_rows != 1) {
                throw new Exception("Room availability changed. Please try again.");
            }

            $stmt->close();

            // Approve the application
            $stmt = $conn->prepare(
                "UPDATE Application
                 SET Application_Status = 'Approved',
                     Admin_Remarks = ?
                 WHERE Application_ID = ?
                 AND Application_Status = 'Pending'"
            );

            $stmt->bind_param("si", $admin_remarks, $application_id);
            $stmt->execute();

            if ($stmt->affected_rows != 1) {
                throw new Exception("Application status could not be updated.");
            }

            $stmt->close();

            // Save all database changes
            $conn->commit();
            $transaction_started = false;

            // Notify the student after successful approval
            if ($application_type == "Room Change Request") {

                $notification_message =
                    "Your room change request (Application ID: " .
                    $application_id .
                    ") has been approved. Your new allocated room is Room " .
                    $new_room_number . ".";

                $message = "Room change approved successfully! The previous room has been released and the new room allocated.";

            } else {

                $notification_message =
                    "Your accommodation application (Application ID: " .
                    $application_id .
                    ") has been approved. Your allocated room is Room " .
                    $new_room_number . ".";

                $message = "Application approved and room allocated successfully!";
            }

            if ($admin_remarks != "") {
                $notification_message .= " Admin Remarks: " . $admin_remarks;
            }

            createNotification(
                $conn,
                "Student",
                $student_id,
                "Hostel Application Approved",
                $notification_message,
                "student-application-status.php"
            );

            $message_type = "success";

        } else {
            throw new Exception("Invalid action.");
        }

    } catch (Throwable $e) {

        if ($transaction_started) {
            $conn->rollback();
            $transaction_started = false;
        }

        $message = $e->getMessage();
        $message_type = "error";
    }
}

// Retrieve all applications with student and allocation information
$sql = "
    SELECT
        a.Application_ID,
        a.Student_ID,
        a.Application_Date,
        a.Application_Type,
        a.Application_Reason,
        a.Application_Status,
        a.Admin_Remarks,
        s.Student_Name,
        s.Student_Department,
        s.Semester,
        s.Student_Email,
        s.Phone_Number,
        al.Room_ID,
        r.Room_Number
    FROM Application a
    LEFT JOIN Student s
        ON a.Student_ID = s.Student_ID
    LEFT JOIN allocation al
        ON a.Student_ID = al.Student_ID
        AND al.Allocation_Status = 'Active'
    LEFT JOIN Room r
        ON al.Room_ID = r.Room_ID
    ORDER BY a.Application_ID DESC
";

$applications = $conn->query($sql);

if (!$applications) {
    die("Error retrieving applications: " . $conn->error);
}

// Retrieve rooms with available seats
$rooms = $conn->query(
    "SELECT Room_ID, Room_Number, Floor, Available_Seats
     FROM Room
     WHERE Available_Seats > 0
     ORDER BY Room_Number"
);

if (!$rooms) {
    die("Error retrieving available rooms: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hostel Applications | Admin Portal</title>

    <link rel="stylesheet" href="css/admin-dashboard.css">

    <style>

        /* Main Page Heading */
        .section-heading {
            color: #185C42;
            font-size: 25px;
            margin-bottom: 15px;
        }

        /* Application Page */
        .application-container {
            width: 100%;
            max-width: 1200px;
            margin: auto;
        }

        /* Application Card */
        .application-card {
            background: white;
            padding: 25px;
            margin: 20px 0;
            border-radius: 10px;
            border: 1px solid #E0E8E2;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        .application-card h3 {
            color: #185C42;
            font-size: 18px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #E0E8E2;
        }

        /* Application Details */
        .application-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .application-details p {
            font-size: 14px;
            line-height: 1.6;
            color: #444;
            overflow-wrap: anywhere;
        }

        .application-details strong {
            color: #185C42;
        }

        /* Status Labels */
        .status {
            display: inline-block;
            font-weight: bold;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
        }

        .pending {
            color: #946200;
            background: #FFF3CD;
        }

        .approved {
            color: #185C42;
            background: #E5F4E9;
        }

        .rejected {
            color: #A3262E;
            background: #FCEBEC;
        }

        /* Application Actions */
        .application-actions {
            border-top: 1px solid #E0E8E2;
            padding-top: 20px;
            margin-top: 15px;
        }

        .application-actions label {
            display: block;
            margin: 14px 0 7px;
            font-weight: bold;
            font-size: 14px;
            color: #185C42;
        }

        .application-actions select,
        .application-actions textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #CBD5D0;
            border-radius: 6px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            background: #FFFFFF;
        }

        .application-actions select:focus,
        .application-actions textarea:focus {
            outline: none;
            border-color: #185C42;
        }

        .application-actions textarea {
            resize: vertical;
            min-height: 75px;
        }

        /* Action Buttons */
        .application-actions button {
            padding: 11px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 14px 8px 0 0;
            color: white;
            font-size: 14px;
            font-weight: bold;
            transition: background 0.2s;
        }

        .approve-btn {
            background: #247A4B;
        }

        .reject-btn {
            background: #B83232;
        }

        .approve-btn:hover {
            background: #195F39;
        }

        .reject-btn:hover {
            background: #922626;
        }

        /* Messages */
        .message {
            padding: 13px 16px;
            border-radius: 6px;
            margin: 18px 0;
            font-size: 14px;
            line-height: 1.6;
        }

        .success {
            background: #E5F4E9;
            color: #185C42;
            border: 1px solid #B9DDC4;
        }

        .error {
            background: #FCEBEC;
            color: #A3262E;
            border: 1px solid #F2C4C7;
        }

        /* Empty State */
        .empty-message {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-top: 20px;
            text-align: center;
            color: #666;
            border: 1px solid #E0E8E2;
        }

        /* Back Link */
        .back-link {
            display: inline-block;
            color: #185C42;
            text-decoration: none;
            margin-top: 20px;
            font-size: 14px;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        /* Confirmation Box */
        .confirmation-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            justify-content: center;
            align-items: center;
            z-index: 9999;
            padding: 20px;
        }

        .confirmation-overlay.show {
            display: flex;
        }

        .confirmation-box {
            background: #FFFFFF;
            width: 100%;
            max-width: 500px;
            padding: 30px 32px;
            border: 1px solid #E0E6ED;
            border-radius: 8px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
        }

        .confirmation-box h2 {
            font-size: 22px;
            margin: 0 0 14px;
        }

        .confirmation-box h2.green {
            color: #185C42;
        }

        .confirmation-box h2.red {
            color: #D93025;
        }

        .confirmation-box p {
            color: #444444;
            font-size: 15px;
            line-height: 1.6;
            margin: 0 0 25px;
        }

        .confirmation-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .confirmation-buttons button {
            padding: 10px 22px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: Arial, sans-serif;
        }

        .cancel-confirmation {
            background: #FFFFFF;
            color: #444444;
            border: 1px solid #C9CED4;
        }

        .cancel-confirmation:hover {
            background: #F3F4F6;
        }

        .confirm-action {
            color: #FFFFFF;
            border: 1px solid transparent;
        }

        .confirm-action.green {
            background: #185C42;
            border-color: #185C42;
        }

        .confirm-action.green:hover {
            background: #124631;
        }

        .confirm-action.red {
            background: #D93025;
            border-color: #D93025;
        }

        .confirm-action.red:hover {
            background: #B9251C;
        }

        .confirm-action:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Responsive Design */
        @media (max-width: 768px) {

            .application-card {
                padding: 18px;
            }

            .application-details {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .application-actions button {
                width: 100%;
                margin-right: 0;
            }

            .confirmation-box {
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

            <a href="admin-application.php"
               class="active"
               aria-current="page"
               style="border-left: 4px solid #D9AD45 !important;">

                <span class="menu-icon">📝</span>
                Hostel Applications
            </a>

            <a href="admin-rooms.php">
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

            <div class="application-container">

                <!-- Page Heading -->
                <h2 class="section-heading">
                    Hostel Applications
                </h2>

                <!-- Success or Error Message -->
                <?php if ($message != ""): ?>

                    <div class="message <?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                    </div>

                <?php endif; ?>

                <!-- Application Cards -->
                <?php if ($applications->num_rows > 0): ?>

                    <?php while ($app = $applications->fetch_assoc()): ?>

                        <div class="application-card">

                            <h3>
                                Application #<?php echo (int)$app["Application_ID"]; ?>
                            </h3>

                            <div class="application-details">

                                <p>
                                    <strong>Student ID:</strong>
                                    <?php echo htmlspecialchars($app["Student_ID"] ?? "Not available", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Student Name:</strong>
                                    <?php echo htmlspecialchars($app["Student_Name"] ?? "Not available", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Department:</strong>
                                    <?php echo htmlspecialchars($app["Student_Department"] ?? "Not available", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Semester:</strong>
                                    <?php echo htmlspecialchars($app["Semester"] ?? "Not available", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Email:</strong>
                                    <?php echo htmlspecialchars($app["Student_Email"] ?? "Not available", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Phone:</strong>
                                    <?php echo htmlspecialchars($app["Phone_Number"] ?? "Not available", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Application Date:</strong>
                                    <?php echo htmlspecialchars($app["Application_Date"] ?? "Not available", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Application Type:</strong>
                                    <?php echo htmlspecialchars($app["Application_Type"] ?? "Not available", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Application Reason:</strong>
                                    <?php echo htmlspecialchars($app["Application_Reason"] ?: "Not provided", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Status:</strong>

                                    <span class="status <?php echo strtolower(htmlspecialchars($app["Application_Status"] ?? "", ENT_QUOTES, "UTF-8")); ?>">
                                        <?php echo htmlspecialchars($app["Application_Status"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?>
                                    </span>
                                </p>

                                <p>
                                    <strong>Current Allocated Room:</strong>
                                    <?php echo htmlspecialchars($app["Room_Number"] ?? "Not allocated", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                                <p>
                                    <strong>Admin Remarks:</strong>
                                    <?php echo htmlspecialchars($app["Admin_Remarks"] ?: "No remark yet.", ENT_QUOTES, "UTF-8"); ?>
                                </p>

                            </div>

                            <!-- Pending Application Actions -->
                            <?php if ($app["Application_Status"] == "Pending"): ?>

                                <form method="POST" class="application-actions">

                                    <input
                                        type="hidden"
                                        name="application_id"
                                        value="<?php echo (int)$app["Application_ID"]; ?>"
                                    >

                                    <label>Select Available Room</label>

                                    <select name="room_id" required>

                                        <option value="">-- Select a Room --</option>

                                        <?php
                                        if ($rooms->num_rows > 0):
                                            $rooms->data_seek(0);

                                            while ($room = $rooms->fetch_assoc()):
                                        ?>

                                            <option value="<?php echo htmlspecialchars($room["Room_ID"], ENT_QUOTES, "UTF-8"); ?>">
                                                Room <?php echo htmlspecialchars($room["Room_Number"], ENT_QUOTES, "UTF-8"); ?>
                                                - Floor <?php echo htmlspecialchars($room["Floor"] ?? "N/A", ENT_QUOTES, "UTF-8"); ?>
                                                (<?php echo (int)$room["Available_Seats"]; ?> seats available)
                                            </option>

                                        <?php
                                            endwhile;
                                        endif;
                                        ?>

                                    </select>

                                    <label>Admin Remarks</label>

                                    <textarea
                                        name="admin_remarks"
                                        maxlength="255"
                                        placeholder="Enter remarks for the student..."
                                    ></textarea>

                                    <button
                                        type="submit"
                                        name="action"
                                        value="approve"
                                        class="approve-btn"
                                    >
                                        Approve & Allocate Room
                                    </button>

                                    <button
                                        type="submit"
                                        name="action"
                                        value="reject"
                                        class="reject-btn"
                                        formnovalidate
                                    >
                                        Reject Application
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty-message">
                        No accommodation applications have been submitted yet.
                    </div>

                <?php endif; ?>

                <a href="admin-dashboard.php" class="back-link">
                    ← Back to Dashboard
                </a>

            </div>

        </section>

    </main>

    <!-- Confirmation Box -->
    <div class="confirmation-overlay" id="confirmationOverlay">

        <div
            class="confirmation-box"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirmationTitle"
            aria-describedby="confirmationMessage">

            <h2 id="confirmationTitle">Confirm Action</h2>

            <p id="confirmationMessage">
                Are you sure you want to continue?
            </p>

            <div class="confirmation-buttons">

                <button
                    type="button"
                    class="cancel-confirmation"
                    id="cancelConfirmation">
                    Cancel
                </button>

                <button
                    type="button"
                    class="confirm-action green"
                    id="confirmAction">
                    Confirm
                </button>

            </div>

        </div>

    </div>

    <!-- Confirmation JavaScript -->
    <script>
        const confirmationOverlay = document.getElementById("confirmationOverlay");
        const confirmationTitle = document.getElementById("confirmationTitle");
        const confirmationMessage = document.getElementById("confirmationMessage");
        const cancelConfirmation = document.getElementById("cancelConfirmation");
        const confirmAction = document.getElementById("confirmAction");
        const logoutLink = document.getElementById("logoutLink");

        let currentForm = null;
        let currentSubmitter = null;
        let currentAction = "";
        let confirmedSubmission = false;

        // Show confirmation box
        function showConfirmation(title, message, color, action) {

            confirmationTitle.textContent = title;
            confirmationMessage.textContent = message;

            confirmationTitle.className = color;
            confirmAction.className = "confirm-action " + color;
            confirmAction.textContent = "Confirm";

            currentAction = action;

            confirmationOverlay.classList.add("show");
            cancelConfirmation.focus();
        }

        // Application approval/rejection confirmation
        document.querySelectorAll(".application-actions").forEach(function(form) {

            form.addEventListener("submit", function(event) {

                // Allow the form after confirmation
                if (confirmedSubmission) {
                    confirmedSubmission = false;
                    return;
                }

                event.preventDefault();

                currentForm = form;
                currentSubmitter = event.submitter;

                const action = currentSubmitter
                    ? currentSubmitter.value
                    : "";

                if (action === "approve") {

                    showConfirmation(
                        "Confirm Approval",
                        "Are you sure you want to approve this application and allocate the selected room?",
                        "green",
                        "approve"
                    );

                } else if (action === "reject") {

                    showConfirmation(
                        "Confirm Rejection",
                        "Are you sure you want to reject this application?",
                        "red",
                        "reject"
                    );

                }

            });

        });

        // Logout confirmation
        logoutLink.addEventListener("click", function(event) {

            event.preventDefault();

            currentForm = null;
            currentSubmitter = null;

            showConfirmation(
                "Confirm Logout",
                "Are you sure you want to log out of your Admin Portal?",
                "red",
                "logout"
            );

        });

        // Cancel confirmation
        cancelConfirmation.addEventListener("click", function() {

            confirmationOverlay.classList.remove("show");

            currentForm = null;
            currentSubmitter = null;
            currentAction = "";

            logoutLink.focus();

        });

        // Confirm selected action
        confirmAction.addEventListener("click", function() {

            if (currentAction === "logout") {

                confirmAction.disabled = true;
                confirmAction.textContent = "Logging out...";

                window.location.href = "logout.php?portal=admin";
                return;
            }

            if (currentForm && currentSubmitter) {

                confirmedSubmission = true;

                currentForm.requestSubmit(currentSubmitter);

            }

        });

        // Close by clicking outside the confirmation box
        confirmationOverlay.addEventListener("click", function(event) {

            if (event.target === confirmationOverlay) {

                confirmationOverlay.classList.remove("show");

                currentForm = null;
                currentSubmitter = null;
                currentAction = "";

                logoutLink.focus();

            }

        });

        // Close using Escape key
        document.addEventListener("keydown", function(event) {

            if (
                event.key === "Escape" &&
                confirmationOverlay.classList.contains("show")
            ) {

                confirmationOverlay.classList.remove("show");

                currentForm = null;
                currentSubmitter = null;
                currentAction = "";

                logoutLink.focus();

            }

        });
    </script>

</body>
</html>

<?php
$applications->free();
$rooms->free();
$conn->close();
?>
