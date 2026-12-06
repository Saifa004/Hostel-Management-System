<?php 
session_start();

// Check whether admin is logged in
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin-login.php");
    exit();
}

require_once "db.php";

// Retrieve student information and allocated room number
$sql = "SELECT
            s.Student_ID,
            s.Student_Name,
            s.Student_Department,
            s.Semester,
            s.Student_Email,
            s.Phone_Number,
            s.Guardian_Name,
            s.Guardian_Contact,
            r.Room_Number
        FROM student s
        LEFT JOIN allocation a
            ON s.Student_ID = a.Student_ID
            AND a.Allocation_Status = 'Active'
        LEFT JOIN room r
            ON a.Room_ID = r.Room_ID
        ORDER BY s.Student_ID";

$result = $conn->query($sql);

if (!$result) {
    die("Error retrieving student records: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Students | Hostel Management System</title>

    <link rel="stylesheet" href="css/admin-dashboard.css">

    <style>

        /* Main Page Heading */
        .section-heading {
            color: #185C42;
            font-size: 25px;
            margin-bottom: 15px;
        }

        /* Student Table Container */
        .student-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 20px;
            border: 1px solid #E0E8E2;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }

        .student-container h3 {
            color: #185C42;
            font-size: 19px;
            margin-bottom: 10px;
        }

        .student-container > p {
            color: #555;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        /* Student Table */
        .student-table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
            font-size: 14px;
        }

        .student-table th,
        .student-table td {
            padding: 14px 12px;
            text-align: center;
            border-bottom: 1px solid #E0E8E2;
        }

        .student-table th {
            background-color: #185C42;
            color: white;
            font-weight: bold;
            white-space: nowrap;
        }

        .student-table tbody tr:nth-child(even) {
            background-color: #F5F8F6;
        }

        .student-table tbody tr:hover {
            background-color: #EAF2ED;
        }

        .student-table td {
            color: #333;
        }

        /* View Details Button */
        .view-details-btn {
            background-color: #185C42;
            color: white;
            border: none;
            padding: 9px 15px;
            border-radius: 5px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            font-family: Arial, sans-serif;
        }

        .view-details-btn:hover {
            background-color: #124832;
        }

        /* Student Details Overlay */
        .details-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            justify-content: center;
            align-items: center;
            z-index: 9998;
            padding: 20px;
        }

        .details-overlay.show {
            display: flex;
        }

        /* Student Details Box */
        .details-box {
            background: #FFFFFF;
            width: 100%;
            max-width: 550px;
            max-height: 85vh;
            overflow-y: auto;
            padding: 28px 30px;
            border: 1px solid #E0E8E2;
            border-radius: 9px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
        }

        .details-box h2 {
            color: #185C42;
            font-size: 22px;
            margin-bottom: 8px;
        }

        .details-intro {
            color: #666;
            font-size: 13px;
            margin-bottom: 22px;
            line-height: 1.6;
        }

        .details-box h3 {
            color: #185C42;
            font-size: 16px;
            margin: 20px 0 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid #E0E8E2;
        }

        /* Details Table */
        .details-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .details-table td {
            padding: 10px 8px;
            border-bottom: 1px solid #EDF0ED;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .details-table td:first-child {
            width: 42%;
            color: #555;
            font-weight: 600;
        }

        .details-table td:last-child {
            color: #333;
        }

        /* Close Details Button */
        .details-close {
            display: block;
            margin: 22px 0 0 auto;
            background: #185C42;
            color: #FFFFFF;
            border: none;
            padding: 10px 24px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: Arial, sans-serif;
        }

        .details-close:hover {
            background: #124832;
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
            color: #185C42;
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
            .student-container {
                padding: 18px;
            }

            .logout-confirmation-box {
                padding: 25px 22px;
            }

            .details-box {
                padding: 23px 20px;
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

            <a href="admin-students.php"
               class="active"
               aria-current="page"
               style="border-left: 4px solid #D9AD45 !important;">

                <span class="menu-icon">👤</span>
                Manage Students
            </a>

            <a href="admin-application.php">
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

            <!-- Page Heading -->
            <h2 class="section-heading">
                Manage Students
            </h2>

            <!-- Student Information Table -->
            <div class="student-container">

                <h3>Student Records</h3>

                <p>
                    View registered student information and their allocated room numbers.
                </p>

                <table class="student-table">

                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Department</th>
                            <th>Semester</th>
                            <th>Email</th>
                            <th>Phone Number</th>
                            <th>Room Number</th>
                            <th>More Info</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($result->num_rows > 0): ?>

                            <?php while ($student = $result->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars($student["Student_ID"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["Student_Name"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["Student_Department"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["Semester"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["Student_Email"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["Phone_Number"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["Room_Number"] ?? "Not Allocated", ENT_QUOTES, "UTF-8"); ?>
                                    </td>

                                    <td>
                                        <button
                                            type="button"
                                            class="view-details-btn"
                                            data-student-id="<?php echo htmlspecialchars($student["Student_ID"] ?? "", ENT_QUOTES, "UTF-8"); ?>"
                                            data-student-name="<?php echo htmlspecialchars($student["Student_Name"] ?? "", ENT_QUOTES, "UTF-8"); ?>"
                                            data-department="<?php echo htmlspecialchars($student["Student_Department"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>"
                                            data-semester="<?php echo htmlspecialchars($student["Semester"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>"
                                            data-email="<?php echo htmlspecialchars($student["Student_Email"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>"
                                            data-phone="<?php echo htmlspecialchars($student["Phone_Number"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>"
                                            data-room="<?php echo htmlspecialchars($student["Room_Number"] ?? "Not Allocated", ENT_QUOTES, "UTF-8"); ?>"
                                            data-guardian-name="<?php echo htmlspecialchars($student["Guardian_Name"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>"
                                            data-guardian-contact="<?php echo htmlspecialchars($student["Guardian_Contact"] ?? "Not provided", ENT_QUOTES, "UTF-8"); ?>">
                                            View Details
                                        </button>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="empty-state">
                                    No student records found.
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

    <!-- Student Details Popup -->
    <div class="details-overlay" id="detailsOverlay">

        <div
            class="details-box"
            role="dialog"
            aria-modal="true"
            aria-labelledby="detailsTitle">

            <h2 id="detailsTitle">Student Details</h2>

            <p class="details-intro">
                Complete student and emergency contact information.
            </p>

            <h3>Student Information</h3>

            <table class="details-table">
                <tr>
                    <td>Student ID</td>
                    <td id="detailStudentID"></td>
                </tr>

                <tr>
                    <td>Student Name</td>
                    <td id="detailStudentName"></td>
                </tr>

                <tr>
                    <td>Department</td>
                    <td id="detailDepartment"></td>
                </tr>

                <tr>
                    <td>Semester</td>
                    <td id="detailSemester"></td>
                </tr>

                <tr>
                    <td>Email</td>
                    <td id="detailEmail"></td>
                </tr>

                <tr>
                    <td>Phone Number</td>
                    <td id="detailPhone"></td>
                </tr>

                <tr>
                    <td>Room Number</td>
                    <td id="detailRoom"></td>
                </tr>
            </table>

            <h3>Emergency Contact Information</h3>

            <table class="details-table">
                <tr>
                    <td>Guardian Name</td>
                    <td id="detailGuardianName"></td>
                </tr>

                <tr>
                    <td>Guardian Contact</td>
                    <td id="detailGuardianContact"></td>
                </tr>
            </table>

            <button
                type="button"
                class="details-close"
                id="closeDetails">
                Close
            </button>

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

        // Student Details Popup
        const detailsOverlay = document.getElementById("detailsOverlay");
        const closeDetails = document.getElementById("closeDetails");
        const viewDetailsButtons = document.querySelectorAll(".view-details-btn");

        // Open student details
        viewDetailsButtons.forEach(function(button) {

            button.addEventListener("click", function() {

                document.getElementById("detailStudentID").textContent =
                    this.dataset.studentId;

                document.getElementById("detailStudentName").textContent =
                    this.dataset.studentName;

                document.getElementById("detailDepartment").textContent =
                    this.dataset.department;

                document.getElementById("detailSemester").textContent =
                    this.dataset.semester;

                document.getElementById("detailEmail").textContent =
                    this.dataset.email;

                document.getElementById("detailPhone").textContent =
                    this.dataset.phone;

                document.getElementById("detailRoom").textContent =
                    this.dataset.room;

                document.getElementById("detailGuardianName").textContent =
                    this.dataset.guardianName;

                document.getElementById("detailGuardianContact").textContent =
                    this.dataset.guardianContact;

                detailsOverlay.classList.add("show");
                closeDetails.focus();

            });

        });

        // Close student details
        closeDetails.addEventListener("click", function() {
            detailsOverlay.classList.remove("show");
        });

        // Close details when clicking outside the box
        detailsOverlay.addEventListener("click", function(event) {
            if (event.target === detailsOverlay) {
                detailsOverlay.classList.remove("show");
            }
        });

        // Close details using Escape key
        document.addEventListener("keydown", function(event) {
            if (
                event.key === "Escape" &&
                detailsOverlay.classList.contains("show")
            ) {
                detailsOverlay.classList.remove("show");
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
$result->free();
$conn->close();
?>
