
<?php
session_start();

if (!isset($_SESSION["student_id"])) {
    header("Location: student-login.php");
    exit();
}

require_once "db.php";

$student_id = $_SESSION["student_id"];

$stmt = $conn->prepare(
    "SELECT Student_ID, Student_Name, Student_Department,
            Semester, Student_Email, Phone_Number,
            Guardian_Name, Guardian_Contact
     FROM student
     WHERE Student_ID = ?"
);

$stmt->bind_param("s", $student_id);
$stmt->execute();

$result = $stmt->get_result();
$student = $result->fetch_assoc();

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Profile | Hostel Management System</title>

    <link rel="stylesheet" href="css/student-dashboard.css">

    <style>
        /* Profile Card */
        .profile-container {
            background-color: white;
            padding: 28px;
            border-radius: 10px;
            border: 1px solid #E0E6ED;
            border-left: 5px solid #164B78;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        /* Profile Header */
        .profile-header {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-bottom: 22px;
        }

        .profile-icon {
            width: 70px;
            height: 70px;
            min-width: 70px;
            border-radius: 50%;
            background-color: #E8F0F7;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .profile-icon svg {
            width: 38px;
            height: 38px;
            stroke: #164B78;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .profile-header h2 {
            color: #164B78;
            font-size: 23px;
            margin-bottom: 6px;
        }

        .profile-header p {
            color: #667788;
            font-size: 14px;
        }

        /* Section Heading */
        .profile-container h3 {
            color: #164B78;
            font-size: 19px;
            margin: 22px 0 15px;
        }

        .profile-divider {
            border: none;
            border-top: 1px solid #E0E6ED;
        }

        /* Profile Information Table */
        .profile-table-container {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #DCE5ED;
            border-radius: 8px;
        }

        .profile-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
        }

        .profile-table th,
        .profile-table td {
            padding: 15px 17px;
            text-align: left;
            border-bottom: 1px solid #E5EAF0;
            font-size: 14px;
        }

        .profile-table th {
            width: 35%;
            color: #164B78;
            background-color: #EAF1F7;
            font-weight: bold;
        }

        .profile-table td {
            color: #333;
        }

        .profile-table tr:nth-child(even) td {
            background-color: #F8FAFC;
        }

        .profile-table tr:last-child th,
        .profile-table tr:last-child td {
            border-bottom: none;
        }

        /* Information Not Found */
        .profile-message {
            background-color: #FFF5DF;
            color: #805D12;
            border: 1px solid #EBD49B;
            padding: 15px;
            border-radius: 7px;
            font-size: 14px;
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
        @media (max-width: 600px) {
            .profile-container {
                padding: 18px 14px;
            }

            .profile-header h2 {
                font-size: 19px;
            }

            .profile-table th,
            .profile-table td {
                padding: 12px 10px;
                font-size: 13px;
            }

            .profile-table th {
                width: 40%;
            }

            .logout-confirmation-box {
                padding: 25px 22px;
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

    <!-- Sidebar -->
    <aside class="sidebar">
        <h3>Student Menu</h3>

        <a href="student-dashboard.php">
            <span class="menu-icon">⌂</span> Dashboard
        </a>

        <a href="student-profile.php" class="active" aria-current="page">
            <span class="menu-icon">👤</span> Student Profile
        </a>

        <a href="hostel-application.php">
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

    <!-- Main Content -->
    <section class="content">

        <h2>Student Profile</h2>

        <p>View your personal and academic information.</p>

        <div class="profile-container">

            <?php if ($student): ?>

                <!-- Profile Header -->
                <div class="profile-header">

                    <div class="profile-icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"></circle>
                            <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"></path>
                        </svg>
                    </div>

                    <div>
                        <h2>
                            <?php echo htmlspecialchars($student["Student_Name"]); ?>
                        </h2>

                        <p>
                            Student ID:
                            <?php echo htmlspecialchars($student["Student_ID"]); ?>
                        </p>
                    </div>

                </div>

                <hr class="profile-divider">

                <h3>Personal Information</h3>

                <div class="profile-table-container">

                    <table class="profile-table">

                        <tbody>

                            <tr>
                                <th>Student ID</th>
                                <td><?php echo htmlspecialchars($student["Student_ID"]); ?></td>
                            </tr>

                            <tr>
                                <th>Student Name</th>
                                <td><?php echo htmlspecialchars($student["Student_Name"]); ?></td>
                            </tr>

                            <tr>
                                <th>Department</th>
                                <td><?php echo htmlspecialchars($student["Student_Department"] ?? "Not Provided"); ?></td>
                            </tr>

                            <tr>
                                <th>Semester</th>
                                <td><?php echo htmlspecialchars($student["Semester"] ?? "Not Provided"); ?></td>
                            </tr>

                            <tr>
                                <th>Email</th>
                                <td><?php echo htmlspecialchars($student["Student_Email"] ?? "Not Provided"); ?></td>
                            </tr>

                            <tr>
                                <th>Phone Number</th>
                                <td><?php echo htmlspecialchars($student["Phone_Number"] ?? "Not Provided"); ?></td>
                            </tr>

                            <tr>
                                <th>Guardian Name</th>
                                <td><?php echo htmlspecialchars($student["Guardian_Name"] ?? "Not Provided"); ?></td>
                            </tr>

                            <tr>
                                <th>Guardian Contact</th>
                                <td><?php echo htmlspecialchars($student["Guardian_Contact"] ?? "Not Provided"); ?></td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <p class="profile-message">
                    Student information could not be found.
                </p>

            <?php endif; ?>

            <a href="student-dashboard.php" class="back-link">
                &larr; Back to Dashboard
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

        // Log out from Student Portal only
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
$conn->close();
?> 
