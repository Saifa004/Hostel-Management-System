
<?php
session_start();

if (!isset($_SESSION["student_id"])) {
    header("Location: student-login.php");
    exit();
}

require_once "db.php";
require_once "notification-functions.php";

$student_id = $_SESSION["student_id"];
$message = "";
$message_type = "";
$existing_application = null;
$has_active_room = false;

// Check active room allocation
$room_check = $conn->prepare(
    "SELECT Allocation_ID
     FROM allocation
     WHERE Student_ID = ?
     AND Allocation_Status = 'Active'
     LIMIT 1"
);

$room_check->bind_param("s", $student_id);
$room_check->execute();

$has_active_room = ($room_check->get_result()->num_rows > 0);
$room_check->close();

// Get latest application
$check = $conn->prepare(
    "SELECT Application_ID, Application_Date,
            Application_Type, Application_Status,
            Admin_Remarks, Application_Reason
     FROM application
     WHERE Student_ID = ?
     ORDER BY Application_ID DESC
     LIMIT 1"
);

$check->bind_param("s", $student_id);
$check->execute();

$result = $check->get_result();
$existing_application = $result->fetch_assoc();

$check->close();

// Check pending application
$has_pending_application = (
    $existing_application &&
    strtolower($existing_application["Application_Status"]) == "pending"
);

// Handle application submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if ($has_pending_application) {

        $message = "Your previous application is still pending. Please wait for the admin's decision.";
        $message_type = "error";

    } else {

        $application_type = $has_active_room
            ? "Room Change Request"
            : "Accommodation";

        $application_reason = trim($_POST["application_reason"] ?? "");

        if ($has_active_room && $application_reason == "") {

            $message = "Please provide a reason for your room change request.";
            $message_type = "error";

        } else {

            $stmt = $conn->prepare(
                "INSERT INTO application
                 (Student_ID, Application_Date, Application_Type,
                  Application_Reason, Application_Status, Admin_Remarks)
                 VALUES (?, CURDATE(), ?, ?, 'Pending', '')"
            );

            $stmt->bind_param(
                "sss",
                $student_id,
                $application_type,
                $application_reason
            );

            if ($stmt->execute()) {

                $message = "Your application has been submitted successfully!";
                $message_type = "success";

                $application_id = $stmt->insert_id;

                $existing_application = [
                    "Application_ID" => $application_id,
                    "Application_Date" => date("Y-m-d"),
                    "Application_Type" => $application_type,
                    "Application_Reason" => $application_reason,
                    "Application_Status" => "Pending",
                    "Admin_Remarks" => ""
                ];

                $has_pending_application = true;

                // Notify administrators
                $admin_query = $conn->query(
                    "SELECT Admin_ID FROM admin"
                );

                if ($admin_query) {

                    while ($admin = $admin_query->fetch_assoc()) {

                        createNotification(
                            $conn,
                            "Admin",
                            (string)$admin["Admin_ID"],
                            "New Hostel Application",
                            "Student ID " . $student_id .
                            " has submitted a " . $application_type .
                            " application. Application ID: " . $application_id,
                            "admin-application.php"
                        );
                    }

                    $admin_query->free();
                }

            } else {

                $message = "Unable to submit your application. Please try again.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }
}

function getStatusClass($status) {
    return "status-" . strtolower(trim($status));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Accommodation Application | Hostel Management</title>

    <link rel="stylesheet" href="css/student-dashboard.css">

    <style>
        .application-container {
            max-width: 850px;
            background-color: white;
            padding: 28px;
            border-radius: 10px;
            border: 1px solid #E0E6ED;
            border-left: 5px solid #164B78;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        .application-container h3 {
            color: #164B78;
            font-size: 19px;
            margin-bottom: 17px;
        }

        .description {
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 23px;
            color: #444;
        }

        .details {
            background-color: #F3F6FA;
            padding: 20px;
            border: 1px solid #E0E6ED;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .details p {
            margin-bottom: 14px;
            font-size: 14px;
            line-height: 1.6;
        }

        .details p:last-child {
            margin-bottom: 0;
        }

        .status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-approved {
            background-color: #E2F4E8;
            color: #237443;
        }

        .status-pending {
            background-color: #FFF2D8;
            color: #946600;
        }

        .status-rejected {
            background-color: #FCEAEA;
            color: #A52A2A;
        }

        .status-default {
            background-color: #E8EDF2;
            color: #526779;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            color: #333;
            margin-bottom: 9px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 13px;
            border: 1px solid #CED6DF;
            border-radius: 6px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            color: #333;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #164B78;
            box-shadow: 0 0 0 3px rgba(22, 75, 120, 0.10);
        }

        .form-group input[readonly] {
            background-color: #F3F6FA;
            color: #526779;
            cursor: not-allowed;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .submit-btn {
            background-color: #164B78;
            color: white;
            border: none;
            padding: 13px 24px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .submit-btn:hover {
            background-color: #28638F;
        }

        .message {
            padding: 14px 16px;
            margin-bottom: 22px;
            border-radius: 7px;
            font-size: 14px;
            line-height: 1.6;
        }

        .message.success {
            background-color: #E7F5EC;
            color: #236B3B;
            border: 1px solid #B8DFC4;
        }

        .message.error {
            background-color: #FCEAEA;
            color: #A52A2A;
            border: 1px solid #EBC0C0;
        }

        .notice {
            background-color: #EAF1F7;
            color: #164B78;
            padding: 16px;
            border: 1px solid #D5E2EF;
            border-radius: 7px;
            font-size: 14px;
            line-height: 1.7;
        }

        .back-link {
            display: inline-block;
            margin-top: 22px;
            color: #164B78;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        /* Application Confirmation Overlay */
        .confirmation-overlay {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.45);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 9999;
        }

        .confirmation-overlay.show {
            display: flex;
        }

        .confirmation-box {
            background: #FFFFFF;
            width: 100%;
            max-width: 500px;
            padding: 30px 32px;
            border-radius: 8px;
            border: 1px solid #E0E6ED;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
            text-align: left;
            animation: modalAppear 0.2s ease;
        }

        .confirmation-box h3 {
            color: #164B78;
            font-size: 20px;
            margin-bottom: 12px;
        }

        .confirmation-box p {
            color: #555;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .confirmation-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        .cancel-btn,
        .confirm-btn {
            padding: 11px 23px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s;
        }

        .cancel-btn {
            background: #FFFFFF;
            color: #444;
            border: 1px solid #CED6DF;
        }

        .cancel-btn:hover {
            background: #F1F3F5;
        }

        .confirm-btn {
            background: #164B78;
            color: #FFFFFF;
            border: 1px solid #164B78;
        }

        .confirm-btn:hover {
            background: #28638F;
        }

        @keyframes modalAppear {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Logout Confirmation */
        .logout-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            justify-content: center;
            align-items: center;
            z-index: 10000;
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

        @media (max-width: 768px) {
            .application-container {
                padding: 20px 16px;
            }

            .confirmation-box,
            .logout-confirmation-box {
                padding: 24px 20px;
            }
        }
    </style>
</head>

<body class="student-theme">

    <header>
        <h1>Hostel Management System</h1>
        <p>Student Portal</p>
    </header>

    <main class="dashboard">

        <aside class="sidebar">
            <h3>Student Menu</h3>

            <a href="student-dashboard.php">
                <span class="menu-icon">⌂</span> Dashboard
            </a>

            <a href="student-profile.php">
                <span class="menu-icon">👤</span> Student Profile
            </a>

            <a href="hostel-application.php" class="active" aria-current="page">
                <span class="menu-icon">📝</span> Accommodation Application
            </a>

            <a href="student-application-status.php">
                <span class="menu-icon">📋</span> Application Status
            </a>

            <a href="student-room.php">
                <span class="menu-icon">🏠</span> Room Information
            </a>

            <a href="student-payment.php">
                <span class="menu-icon">💳</span> Payment Records
            </a>

            <a href="student-notices.php">
                <span class="menu-icon">🔔</span> Notices
            </a>

            <!-- Rules & Regulations -->
            <a href="student-rules.php">
                <span class="menu-icon">📖</span> Rules & Regulations
            </a>

            <a href="#" class="logout-link" id="logoutLink">
                <span class="menu-icon">↪</span> Logout
            </a>
        </aside>

        <section class="content">

            <h2>Accommodation Application</h2>

            <p>Submit and view your hostel accommodation application.</p>

            <div class="application-container">

                <?php if ($message != ""): ?>
                    <div class="message <?php echo htmlspecialchars($message_type); ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($has_pending_application): ?>

                    <h3>Your Application Details</h3>

                    <div class="details">

                        <p>
                            <strong>Application ID:</strong>
                            <?php echo htmlspecialchars($existing_application["Application_ID"]); ?>
                        </p>

                        <p>
                            <strong>Application Date:</strong>
                            <?php echo htmlspecialchars($existing_application["Application_Date"]); ?>
                        </p>

                        <p>
                            <strong>Application Type:</strong>
                            <?php echo htmlspecialchars($existing_application["Application_Type"]); ?>
                        </p>

                        <p>
                            <strong>Application Status:</strong>

                            <?php
                            $status = $existing_application["Application_Status"];
                            $status_class = getStatusClass($status);
                            ?>

                            <span class="status <?php echo htmlspecialchars($status_class); ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </p>

                        <?php if (!empty($existing_application["Application_Reason"])): ?>
                            <p>
                                <strong>Application Reason:</strong>
                                <?php echo htmlspecialchars($existing_application["Application_Reason"]); ?>
                            </p>
                        <?php endif; ?>

                        <p>
                            <strong>Admin Remark:</strong>
                            <?php echo htmlspecialchars($existing_application["Admin_Remarks"] ?: "No remark yet."); ?>
                        </p>

                    </div>

                    <div class="notice">
                        Your application is waiting for the administrator's decision.
                        You can submit another application after it has been approved or rejected.
                    </div>

                <?php else: ?>

                    <?php if ($existing_application): ?>

                        <h3>Previous Application</h3>

                        <div class="details">

                            <p>
                                <strong>Application ID:</strong>
                                <?php echo htmlspecialchars($existing_application["Application_ID"]); ?>
                            </p>

                            <p>
                                <strong>Application Type:</strong>
                                <?php echo htmlspecialchars($existing_application["Application_Type"]); ?>
                            </p>

                            <p>
                                <strong>Application Status:</strong>

                                <?php
                                $status = $existing_application["Application_Status"];
                                $status_class = getStatusClass($status);
                                ?>

                                <span class="status <?php echo htmlspecialchars($status_class); ?>">
                                    <?php echo htmlspecialchars($status); ?>
                                </span>
                            </p>

                            <p>
                                <strong>Admin Remark:</strong>
                                <?php echo htmlspecialchars($existing_application["Admin_Remarks"] ?: "No remark provided."); ?>
                            </p>

                        </div>

                    <?php endif; ?>

                    <p class="description">

                        <?php if ($has_active_room): ?>

                            You already have an allocated hostel room.
                            You can submit a room change request if you want to change your current room.
                            The administrator will review your request.

                        <?php else: ?>

                            Submit an application to request hostel accommodation.
                            The hostel administrator will review your application
                            and assign an available room if approved.

                        <?php endif; ?>

                    </p>

                    <form method="POST" action="" id="applicationForm">

                        <div class="form-group">

                            <label for="application_type">Application Type</label>

                            <input
                                type="text"
                                id="application_type"
                                value="<?php echo $has_active_room ? 'Room Change Request' : 'New Accommodation'; ?>"
                                readonly
                            >

                        </div>

                        <?php if ($has_active_room): ?>

                            <div class="form-group">

                                <label for="application_reason">
                                    Reason for Room Change
                                </label>

                                <textarea
                                    id="application_reason"
                                    name="application_reason"
                                    placeholder="Explain why you want to change your room..."
                                    required></textarea>

                            </div>

                        <?php endif; ?>

                        <button type="submit" name="submit_application" class="submit-btn">
                            Submit Application
                        </button>

                    </form>

                <?php endif; ?>

                <a href="student-dashboard.php" class="back-link">
                    &larr; Back to Student Dashboard
                </a>

            </div>

        </section>

    </main>

    <!-- Application Confirmation Box -->
    <div
        class="confirmation-overlay"
        id="confirmationOverlay"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirmationTitle"
        aria-describedby="confirmationMessage"
    >

        <div class="confirmation-box">

            <h3 id="confirmationTitle">Confirm Application</h3>

            <p id="confirmationMessage">
                Are you sure you want to submit your application?
            </p>

            <div class="confirmation-actions">

                <button
                    type="button"
                    class="cancel-btn"
                    id="cancelConfirmation"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="confirm-btn"
                    id="confirmSubmission"
                >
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
                Are you sure you want to log out of your Student Portal?
            </p>

            <div class="logout-buttons">

                <button type="button" class="cancel-logout" id="cancelLogout">
                    Cancel
                </button>

                <button type="button" class="confirm-logout" id="confirmLogout">
                    Confirm
                </button>

            </div>
        </div>
    </div>

    <script>
        // Application Confirmation
        const applicationForm = document.getElementById("applicationForm");
        const confirmationOverlay = document.getElementById("confirmationOverlay");

        const cancelButton = document.getElementById("cancelConfirmation");
        const confirmButton = document.getElementById("confirmSubmission");

        const confirmationMessage = document.getElementById("confirmationMessage");

        const isRoomChange = <?php echo $has_active_room ? "true" : "false"; ?>;

        if (applicationForm) {

            applicationForm.addEventListener("submit", function(event) {

                event.preventDefault();

                if (isRoomChange) {

                    confirmationMessage.textContent =
                        "Are you sure you want to submit your room change request?";

                } else {

                    confirmationMessage.textContent =
                        "Are you sure you want to submit your accommodation application?";

                }

                confirmationOverlay.classList.add("show");
                confirmButton.focus();

            });

            cancelButton.addEventListener("click", function() {

                confirmationOverlay.classList.remove("show");

            });

            confirmButton.addEventListener("click", function() {

                confirmButton.disabled = true;
                confirmButton.textContent = "Submitting...";

                HTMLFormElement.prototype.submit.call(applicationForm);

            });

            confirmationOverlay.addEventListener("click", function(event) {

                if (event.target === confirmationOverlay) {
                    confirmationOverlay.classList.remove("show");
                }

            });

            document.addEventListener("keydown", function(event) {

                if (
                    event.key === "Escape" &&
                    confirmationOverlay.classList.contains("show")
                ) {
                    confirmationOverlay.classList.remove("show");
                }

            });

        }

        // Logout Confirmation
        const logoutLink = document.getElementById("logoutLink");
        const logoutOverlay = document.getElementById("logoutOverlay");
        const cancelLogout = document.getElementById("cancelLogout");
        const confirmLogout = document.getElementById("confirmLogout");

        logoutLink.addEventListener("click", function(event) {
            event.preventDefault();
            logoutOverlay.classList.add("show");
            cancelLogout.focus();
        });

        cancelLogout.addEventListener("click", function() {
            logoutOverlay.classList.remove("show");
            logoutLink.focus();
        });

        confirmLogout.addEventListener("click", function() {
            confirmLogout.disabled = true;
            confirmLogout.textContent = "Logging out...";

            // Log out from Student Portal only
            window.location.href = "logout.php?portal=student";
        });

        logoutOverlay.addEventListener("click", function(event) {
            if (event.target === logoutOverlay) {
                logoutOverlay.classList.remove("show");
                logoutLink.focus();
            }
        });

        document.addEventListener("keydown", function(event) {
            if (
                event.key === "Escape" &&
                logoutOverlay.classList.contains("show")
            ) {
                logoutOverlay.classList.remove("show");
                logoutLink.focus();
            }
        });
    </script>

</body>
</html>

<?php
$conn->close();
?>  