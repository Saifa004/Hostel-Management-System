
<?php
session_start();

// Check whether the student is logged in
if (!isset($_SESSION["student_id"])) {
    header("Location: student-login.php");
    exit();
}

require_once "db.php";

$student_id = $_SESSION["student_id"];

// Retrieve all applications submitted by the student
$stmt = $conn->prepare(
    "SELECT Application_ID, Application_Date, Application_Type,
            Application_Status, Admin_Remarks
     FROM application
     WHERE Student_ID = ?
     ORDER BY Application_ID DESC"
);

$stmt->bind_param("s", $student_id);
$stmt->execute();

$result = $stmt->get_result();

// Store all application records
$applications = $result->fetch_all(MYSQLI_ASSOC);

// Separate current and previous applications
$currentApplication = null;
$previousApplications = [];

if (!empty($applications)) {
    $currentApplication = $applications[0];
    $previousApplications = array_slice($applications, 1);
}

// Generate status CSS class
function getStatusClass($status) {
    $status = strtolower(trim($status));

    if (in_array($status, ["approved", "pending", "rejected"])) {
        return "status-" . $status;
    }

    return "status-default";
}

// Display application table
function displayApplicationTable($records) {
    ?>

    <div class="table-container">

        <table class="application-table">

            <thead>
                <tr>
                    <th>Application ID</th>
                    <th>Application Date</th>
                    <th>Application Type</th>
                    <th>Status</th>
                    <th>Admin Remarks</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($records as $row): ?>

                    <?php
                    $status = $row["Application_Status"] ?? "Pending";
                    $status_class = getStatusClass($status);
                    ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($row["Application_ID"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["Application_Date"]); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row["Application_Type"]); ?>
                        </td>

                        <td>
                            <span class="status <?php echo htmlspecialchars($status_class); ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $row["Admin_Remarks"] ?: "No remarks"
                            );
                            ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <?php
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Application Status | Hostel Management System</title>

    <link rel="stylesheet" href="css/student-dashboard.css">

    <style>
        /* Application Table Container */
        .table-container {
            width: 100%;
            overflow-x: auto;
            margin-top: 22px;
            border: 1px solid #E0E6ED;
            border-radius: 8px;
        }

        /* Application Table */
        .application-table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
            background-color: white;
        }

        .application-table th,
        .application-table td {
            padding: 14px 15px;
            border-bottom: 1px solid #E5EAF0;
            text-align: left;
            font-size: 14px;
        }

        /* Table Heading */
        .application-table th {
            background-color: #164B78;
            color: white;
            font-weight: bold;
            white-space: nowrap;
        }

        /* Alternating Rows */
        .application-table tbody tr:nth-child(even) {
            background-color: #F3F6FA;
        }

        .application-table tbody tr:hover {
            background-color: #EAF1F7;
        }

        .application-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Application Status */
        .status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        /* Approved - Green */
        .status-approved {
            background-color: #E2F4E8;
            color: #237443;
        }

        /* Pending - Yellow */
        .status-pending {
            background-color: #FFF2D8;
            color: #946600;
        }

        /* Rejected - Red */
        .status-rejected {
            background-color: #FCEAEA;
            color: #A52A2A;
        }

        /* Other / Unknown Status */
        .status-default {
            background-color: #E8EDF2;
            color: #526779;
        }

        /* Empty Message */
        .empty-message {
            background-color: #F3F6FA;
            border: 1px solid #E0E6ED;
            border-radius: 8px;
            padding: 22px;
            margin-top: 20px;
            color: #444;
            font-size: 14px;
            line-height: 1.7;
        }

        .empty-message a {
            display: inline-block;
            margin-top: 10px;
            color: #164B78;
            font-weight: bold;
            text-decoration: none;
        }

        .empty-message a:hover {
            text-decoration: underline;
        }

        /* Section Heading */
        .application-section {
            margin-top: 28px;
        }

        .application-section h3 {
            color: #164B78;
            font-size: 18px;
            margin-bottom: 8px;
        }

        /* Back Link */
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
            .dashboard-card {
                padding: 18px;
            }

            .application-table th,
            .application-table td {
                padding: 11px;
            }
        }

        @media (max-width: 600px) {
            .logout-confirmation-box {
                padding: 25px 22px;
            }
        }
    </style>
</head>

<body class="student-theme">

    <!-- Header -->
    <header>
        <h1>Hostel Management System</h1>
        <p>Student Portal</p>
    </header>

    <!-- Dashboard Layout -->
    <main class="dashboard">

        <!-- Sidebar -->
        <aside class="sidebar">
            <h3>Student Menu</h3>

            <a href="student-dashboard.php">
                <span class="menu-icon">⌂</span> Dashboard
            </a>

            <a href="student-profile.php">
                <span class="menu-icon">👤</span> Student Profile
            </a>

            <a href="hostel-application.php">
                <span class="menu-icon">📝</span> Accommodation Application
            </a>

            <a href="student-application-status.php" class="active" aria-current="page">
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

        <!-- Main Content -->
        <section class="content">

            <div class="dashboard-card">

                <h2>Application Status</h2>

                <p>View the status of your hostel applications.</p>

                <?php if (!empty($currentApplication)): ?>

                    <!-- Current Application -->
                    <div class="application-section">

                        <h3>Current Application</h3>

                        <?php
                        displayApplicationTable([$currentApplication]);
                        ?>

                    </div>

                    <!-- Previous Applications -->
                    <div class="application-section">

                        <h3>Previous Applications</h3>

                        <?php if (!empty($previousApplications)): ?>

                            <?php
                            displayApplicationTable($previousApplications);
                            ?>

                        <?php else: ?>

                            <div class="empty-message">
                                You have no previous applications.
                            </div>

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-message">

                        You have not submitted any applications yet.

                        <br>

                        <a href="hostel-application.php">
                            Submit an Accommodation Application
                        </a>

                    </div>

                <?php endif; ?>

                <a href="student-dashboard.php" class="back-link">
                    &larr; Back to Student Dashboard
                </a>

            </div>

        </section>

    </main>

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

    <!-- Logout Confirmation JavaScript -->
    <script>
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

            window.location.href = "logout.php?portal=student";
        });

        // Close when clicking outside the box
        logoutOverlay.addEventListener("click", function(event) {
            if (event.target === logoutOverlay) {
                logoutOverlay.classList.remove("show");
                logoutLink.focus();
            }
        });

        // Close using Escape key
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
$stmt->close();
$conn->close();
?> 
