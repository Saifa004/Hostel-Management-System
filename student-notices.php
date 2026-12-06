<?php
session_start();

// Check whether the student is logged in
if (!isset($_SESSION["student_id"])) {
    header("Location: student-login.php");
    exit();
}

require_once "db.php";

// Retrieve all notices
$stmt = $conn->prepare(
    "SELECT Notice_ID, Notice_Title, Notice_Content, Publish_Date
     FROM notice
     ORDER BY Publish_Date DESC, Notice_ID DESC"
);

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notices | Hostel Management System</title>

    <link rel="stylesheet" href="css/student-dashboard.css">

    <style>
        /* Notice Card */
        .notice-card {
            background-color: white;
            border: 1px solid #E0E6ED;
            border-left: 5px solid #164B78;
            border-radius: 9px;
            padding: 22px;
            margin-top: 20px;
            box-shadow: 0 3px 9px rgba(0, 0, 0, 0.04);
            transition: 0.2s;
        }

        .notice-card:hover {
            box-shadow: 0 4px 13px rgba(0, 0, 0, 0.08);
        }

        /* Notice Heading */
        .notice-card h3 {
            color: #164B78;
            font-size: 18px;
            margin-bottom: 10px;
            line-height: 1.5;
        }

        /* Notice Date */
        .notice-date {
            display: block;
            color: #687786;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        /* Notice Content */
        .notice-content {
            color: #444;
            font-size: 14px;
            line-height: 1.8;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        /* Notice ID */
        .notice-id {
            display: inline-block;
            background-color: #EAF1F7;
            color: #164B78;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        /* No Notice Message */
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
            .notice-card {
                padding: 18px 15px;
            }

            .notice-card h3 {
                font-size: 16px;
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

            <a href="student-room.php">
                <span class="menu-icon">🏠</span> Room Information
            </a>

            <a href="student-payment.php">
                <span class="menu-icon">💳</span> Payment Records
            </a>

            <a href="student-notices.php" class="active" aria-current="page">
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

                <h2>Notices</h2>

                <p>View the latest hostel announcements and notices.</p>

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <div class="notice-card">

                            <span class="notice-id">
                                Notice #<?php echo htmlspecialchars($row["Notice_ID"]); ?>
                            </span>

                            <h3>
                                <?php echo htmlspecialchars($row["Notice_Title"]); ?>
                            </h3>

                            <span class="notice-date">
                                Published on:
                                <?php echo htmlspecialchars($row["Publish_Date"]); ?>
                            </span>

                            <div class="notice-content">
                                <?php echo nl2br(htmlspecialchars($row["Notice_Content"])); ?>
                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty-message">
                        No notices are available at the moment.
                        Please check again later for new hostel announcements.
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
