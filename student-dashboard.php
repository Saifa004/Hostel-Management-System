
<?php
session_start();

// Check whether the student is logged in
if (!isset($_SESSION["student_id"])) {
    header("Location: student-login.php");
    exit();
}

$student_name = htmlspecialchars(
    $_SESSION["student_name"] ?? "Student",
    ENT_QUOTES,
    "UTF-8"
);

// Set Bangladesh timezone
date_default_timezone_set("Asia/Dhaka");

// Get current day and date
$current_day = date("l");
$current_date = date("d F Y");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | Hostel Management</title>

    <link rel="stylesheet" href="css/student-dashboard.css">
    <link rel="stylesheet" href="css/notifications.css">

    <style>
        /* Header layout */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .student-header-text {
            text-align: left;
        }

        .student-header-text h1,
        .student-header-text p {
            margin-top: 0;
            margin-bottom: 0;
        }

        /* Header Right Section */
        .header-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        /* Search Box */
        .header-search {
            display: flex;
            align-items: center;
            width: 190px;
            height: 40px;
            background-color: #FFFFFF;
            border: 1px solid #D5E0EA;
            border-radius: 7px;
            padding: 0 11px;
            gap: 8px;
        }

        .header-search svg {
            width: 19px;
            height: 19px;
            flex-shrink: 0;
            fill: none;
            stroke: #164B78;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .header-search input {
            width: 100%;
            min-width: 0;
            border: none;
            outline: none;
            background: transparent;
            color: #333333;
            font-size: 14px;
            font-family: Arial, sans-serif;
        }

        .header-search input::placeholder {
            color: #888888;
        }

        .header-search:focus-within {
            border-color: #D9AD45;
            box-shadow: 0 0 0 2px rgba(217, 173, 69, 0.15);
        }

        /* Notification Bell */
        .header-notification {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .header-notification .notification-bell {
            color: #ffffff;
            font-size: 25px;
            padding: 8px;
        }

        .header-notification .notification-bell svg {
            width: 25px;
            height: 25px;
            display: block;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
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

        /* Responsive Header */
        @media (max-width: 600px) {
            header {
                gap: 12px;
            }

            .student-header-text h1 {
                font-size: 20px;
            }

            .header-right {
                gap: 8px;
            }

            .header-search {
                width: 150px;
                height: 37px;
            }

            .header-notification .notification-bell {
                font-size: 22px;
            }

            .logout-confirmation-box {
                padding: 25px 22px;
            }
        }
    </style>

</head>

<body class="student-theme">

    <!-- Header -->
    <header>

        <div class="student-header-text">
            <h1>Hostel Management System</h1>
            <p>Student Portal</p>
        </div>

        <!-- Header Right Section -->
        <div class="header-right">

            <!-- Search Box -->
            <form action="student-search.php" method="GET" class="header-search">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m16 16 4 4"></path>
                </svg>

                <input
                    type="search"
                    name="q"
                    placeholder="Search..."
                    aria-label="Search records"
                    required
                >

            </form>

            <!-- Notification Bell -->
            <div class="notification-area header-notification">

                <button
                    type="button"
                    class="notification-bell"
                    id="notificationBell"
                    aria-label="View notifications"
                    title="Notifications">

                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                        <path d="M10 21h4"></path>
                    </svg>

                    <span
                        class="notification-count"
                        id="notificationCount"
                        style="display: none;">
                        0
                    </span>

                </button>

                <!-- Notification Dropdown -->
                <div
                    class="notification-dropdown"
                    id="notificationDropdown">

                    <div class="notification-header">
                        Student Notifications
                    </div>

                    <div id="notificationList">

                        <div class="no-notifications">
                            Loading notifications...
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </header>

    <!-- Dashboard Layout -->
    <main class="dashboard">

        <!-- Sidebar -->
        <aside class="sidebar">

            <h3>Student Menu</h3>

            <a href="student-dashboard.php" class="active" aria-current="page">
                <span class="menu-icon">⌂</span>
                Dashboard
            </a>

            <a href="student-profile.php">
                <span class="menu-icon">👤</span>
                Student Profile
            </a>

            <a href="hostel-application.php">
                <span class="menu-icon">📝</span>
                Accommodation Application
            </a>

            <a href="student-application-status.php">
                <span class="menu-icon">📋</span>
                Application Status
            </a>

            <a href="student-room.php">
                <span class="menu-icon">🏠</span>
                Room Information
            </a>

            <a href="student-payment.php">
                <span class="menu-icon">💳</span>
                Payment Records
            </a>

            <a href="student-notices.php">
                <span class="menu-icon">🔔</span>
                Notices
            </a>

            <!-- Rules & Regulations -->
            <a href="student-rules.php">
                <span class="menu-icon">📖</span>
                Rules & Regulations
            </a>

            <a href="#" class="logout-link" id="logoutLink">
                <span class="menu-icon">↪</span>
                Logout
            </a>

        </aside>

        <!-- Main Content -->
        <section class="content">

            <!-- Welcome Section -->
            <div class="welcome-panel">

                <div>
                    <h2>Welcome, <?php echo $student_name; ?>!</h2>

                    <p>
                        Welcome to your Student Portal.
                        Manage your hostel information and stay updated.
                    </p>
                </div>

                <!-- Current Day and Date -->
                <div class="welcome-date">

                    <span class="welcome-day">
                        <?php echo $current_day; ?>
                    </span>

                    <span class="welcome-full-date">
                        <?php echo $current_date; ?>
                    </span>

                </div>

            </div>

            <h2 class="section-heading">Dashboard Overview</h2>

            <!-- Dashboard Cards -->
            <div class="dashboard-grid">

                <!-- Student Profile -->
                <div class="dashboard-card">

                    <span class="card-icon">👤</span>

                    <h3>
                        <a href="student-profile.php">Student Profile</a>
                    </h3>

                    <p>
                        View your personal and academic information.
                    </p>

                </div>

                <!-- Accommodation Application -->
                <div class="dashboard-card">

                    <span class="card-icon">📝</span>

                    <h3>
                        <a href="hostel-application.php">Accommodation Application</a>
                    </h3>

                    <p>
                        Submit your hostel accommodation application.
                    </p>

                </div>

                <!-- Application Status -->
                <div class="dashboard-card">

                    <span class="card-icon">📋</span>

                    <h3>
                        <a href="student-application-status.php">Application Status</a>
                    </h3>

                    <p>
                        View your application details and approval status.
                    </p>

                </div>

                <!-- Room Information -->
                <div class="dashboard-card">

                    <span class="card-icon">🏠</span>

                    <h3>
                        <a href="student-room.php">Room Information</a>
                    </h3>

                    <p>
                        View your room and seat allocation details.
                    </p>

                </div>

                <!-- Payment Records -->
                <div class="dashboard-card">

                    <span class="card-icon">💳</span>

                    <h3>
                        <a href="student-payment.php">Payment Records</a>
                    </h3>

                    <p>
                        View your hostel payment history and status.
                    </p>

                </div>

                <!-- Notices -->
                <div class="dashboard-card">

                    <span class="card-icon">🔔</span>

                    <h3>
                        <a href="student-notices.php">Notices</a>
                    </h3>

                    <p>
                        View notices published by the hostel admin.
                    </p>

                </div>

                <!-- Rules & Regulations -->
                <div class="dashboard-card">

                    <span class="card-icon">📖</span>

                    <h3>
                        <a href="student-rules.php">
                            Rules & Regulations
                        </a>
                    </h3>

                    <p>
                        Read important hostel rules, regulations and guidelines.
                    </p>

                </div>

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

    <!-- Notification JavaScript -->
    <script src="js/notifications.js"></script>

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