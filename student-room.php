<?php
session_start();

// Check whether the student is logged in
if (!isset($_SESSION["student_id"])) {
    header("Location: student-login.php");
    exit();
}

require_once "db.php";

$student_id = $_SESSION["student_id"];

// Retrieve the student's active room allocation
$stmt = $conn->prepare(
    "SELECT a.Allocation_ID, a.Allocation_Date,
            a.Allocation_Status, r.Room_ID,
            r.Room_Number, r.Floor, r.Room_Capacity
     FROM allocation a
     INNER JOIN room r ON a.Room_ID = r.Room_ID
     WHERE a.Student_ID = ?
       AND a.Allocation_Status = 'Active'
     ORDER BY a.Allocation_ID DESC
     LIMIT 1"
);

$stmt->bind_param("s", $student_id);
$stmt->execute();

$result = $stmt->get_result();
$room = $result->fetch_assoc();

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Room Information | Hostel Management System</title>

    <link rel="stylesheet" href="css/student-dashboard.css">

    <style>
        /* Room Information Container */
        .room-container {
            width: 100%;
            max-width: 850px;
            background-color: white;
            padding: 25px;
            border: 1px solid #E0E6ED;
            border-left: 5px solid #164B78;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        /* Room Table Container */
        .room-table-container {
            width: 100%;
            overflow-x: auto;
            margin-top: 22px;
            border: 1px solid #E0E6ED;
            border-radius: 8px;
        }

        /* Room Table */
        .room-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
        }

        .room-table th,
        .room-table td {
            padding: 15px;
            border-bottom: 1px solid #E5EAF0;
            text-align: left;
            font-size: 14px;
        }

        /* Table Labels */
        .room-table th {
            width: 35%;
            background-color: #F3F6FA;
            color: #164B78;
            font-weight: bold;
        }

        .room-table td {
            color: #333;
        }

        .room-table tr:last-child th,
        .room-table tr:last-child td {
            border-bottom: none;
        }

        /* Allocation Status */
        .status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            background-color: #E2F4E8;
            color: #237443;
            font-size: 12px;
            font-weight: bold;
        }

        /* No Room Message */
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
            .room-container {
                padding: 18px 14px;
            }

            .room-table th,
            .room-table td {
                padding: 12px;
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

            <a href="student-application-status.php">
                <span class="menu-icon">📋</span> Application Status
            </a>

            <a href="student-room.php" class="active" aria-current="page">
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

            <div class="room-container">

                <h2>Room Information</h2>

                <p>View your assigned hostel room details.</p>

                <?php if ($room): ?>

                    <div class="room-table-container">

                        <table class="room-table">

                            <tbody>

                                <tr>
                                    <th>Allocation ID</th>
                                    <td>
                                        <?php echo htmlspecialchars($room["Allocation_ID"]); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th>Room ID</th>
                                    <td>
                                        <?php echo htmlspecialchars($room["Room_ID"]); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th>Room Number</th>
                                    <td>
                                        <?php echo htmlspecialchars($room["Room_Number"]); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th>Floor</th>
                                    <td>
                                        <?php echo htmlspecialchars($room["Floor"]); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th>Room Capacity</th>
                                    <td>
                                        <?php echo htmlspecialchars($room["Room_Capacity"]); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th>Allocation Date</th>
                                    <td>
                                        <?php echo htmlspecialchars($room["Allocation_Date"]); ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th>Allocation Status</th>
                                    <td>
                                        <span class="status">
                                            <?php echo htmlspecialchars($room["Allocation_Status"]); ?>
                                        </span>
                                    </td>
                                </tr>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty-message">
                        You have not been allocated a room yet.
                        Your room information will appear here once the administrator assigns a room to you.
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
                <button type="button" class="cancel-logout" id="cancelLogout">
                    Cancel
                </button>

                <button type="button" class="confirm-logout" id="confirmLogout">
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
$conn->close();
?>
