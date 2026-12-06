<?php
session_start();

// Check whether the admin is logged in
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin-login.php");
    exit();
}

$admin_name = htmlspecialchars(
    $_SESSION["admin_name"] ?? "Admin",
    ENT_QUOTES,
    "UTF-8"
);

// Set Bangladesh timezone
date_default_timezone_set("Asia/Dhaka");

// Database connection
require_once "db.php";

// Function to get dashboard statistics
function getCount($conn, $sql) {
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        return (int) $row["total"];
    }

    return 0;
}

// Fetch dashboard statistics
$total_students = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM student"
);

$pending_applications = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM application
     WHERE Application_Status = 'Pending'"
);

$active_allocations = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM allocation
     WHERE Allocation_Status = 'Active'"
);

$pending_payments = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM payment
     WHERE Payment_Status = 'Pending'"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Hostel Management</title>

    <link rel="stylesheet" href="css/admin-dashboard.css">
    <link rel="stylesheet" href="css/notifications.css">

    <style>
        .dashboard-card {
            display: block;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-3px);
        }

        .dashboard-card .card-icon {
            font-size: 28px;
            margin-bottom: 12px;
        }

        /* Header layout */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .admin-header-text {
            text-align: left;
        }

        .admin-header-text h1,
        .admin-header-text p {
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
            stroke: #185C42;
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

        /* Welcome section */
        .welcome-panel {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .welcome-date {
            display: flex;
            flex-direction: column;
            text-align: right;
        }

        .welcome-day {
            font-weight: bold;
        }

        .welcome-full-date {
            font-size: 14px;
        }

        /* Compact Statistics Bar */
        .statistics-section {
            margin-top: 20px;
            margin-bottom: 22px;
            padding: 14px 18px;
            background: #FFFFFF;
            border: 1px solid #E0E8E3;
            border-radius: 7px;
        }

        .statistics-title {
            font-size: 13px;
            font-weight: 600;
            color: #185C42;
            margin: 0 0 13px;
        }

        .statistics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
        }

        /* Clickable Statistics */
        .stat-item {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 3px 15px;
            border-right: 1px solid #E5EAE7;
            text-decoration: none;
            color: inherit;
            transition: background 0.2s ease;
            border-radius: 5px;
        }

        .stat-item:hover {
            background: #F4F8F5;
        }

        .stat-item:focus-visible {
            outline: 2px solid #185C42;
            outline-offset: 2px;
        }

        .stat-item:first-child {
            padding-left: 0;
        }

        .stat-item:last-child {
            border-right: none;
            padding-right: 0;
        }

        .stat-number {
            font-size: 23px;
            font-weight: bold;
            color: #185C42;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 12px;
            color: #626B66;
            line-height: 1.4;
        }

        /* Responsive Statistics */
        @media (max-width: 700px) {
            .statistics-grid {
                grid-template-columns: repeat(2, 1fr);
                row-gap: 14px;
            }

            .stat-item:nth-child(2) {
                border-right: none;
            }

            .stat-item:nth-child(3) {
                padding-left: 0;
            }

            .stat-item:nth-child(4) {
                padding-right: 0;
            }
        }

        @media (max-width: 400px) {
            .stat-item {
                padding: 3px 8px;
                gap: 7px;
            }

            .stat-number {
                font-size: 20px;
            }

            .stat-label {
                font-size: 11px;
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

            .admin-header-text h1 {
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

<body class="admin-theme">

    <!-- Header -->
    <header>

        <div class="admin-header-text">
            <h1>Hostel Management System</h1>
            <p>Admin Portal</p>
        </div>

        <!-- Header Right Section -->
        <div class="header-right">

            <!-- Search Box -->
            <form action="admin-search.php" method="GET" class="header-search">

                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m16 16 4 4"></path>
                </svg>

                <input
                    type="search"
                    name="q"
                    placeholder="Search..."
                    aria-label="Search records"
                    autocomplete="off"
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
                        Admin Notifications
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

            <h3>Admin Menu</h3>

            <a href="admin-dashboard.php"
               class="active"
               aria-current="page"
               style="border-left: 4px solid #D9AD45 !important;">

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

            <!-- Welcome Section -->
            <div class="welcome-panel">

                <div>
                    <h2>Admin Dashboard</h2>

                    <p>
                        Welcome, <?php echo $admin_name; ?>!
                    </p>
                </div>

                <!-- Current Day and Date -->
                <div class="welcome-date">

                    <span class="welcome-day">
                        <?php echo date("l"); ?>
                    </span>

                    <span class="welcome-full-date">
                        <?php echo date("d F Y"); ?>
                    </span>

                </div>

            </div>

            <!-- Compact Statistics Bar -->
            <div class="statistics-section">

                <h3 class="statistics-title">
                    Hostel Overview
                </h3>

                <div class="statistics-grid">

                    <!-- Total Students -->
                    <a href="admin-students.php"
                       class="stat-item"
                       title="View all students">

                        <div class="stat-number">
                            <?php echo $total_students; ?>
                        </div>

                        <div class="stat-label">
                            Total<br>Students
                        </div>

                    </a>

                    <!-- Pending Applications -->
                    <a href="admin-application.php"
                       class="stat-item"
                       title="View hostel applications">

                        <div class="stat-number">
                            <?php echo $pending_applications; ?>
                        </div>

                        <div class="stat-label">
                            Pending<br>Applications
                        </div>

                    </a>

                    <!-- Active Allocations -->
                    <a href="admin-rooms.php"
                       class="stat-item"
                       title="View room allocations">

                        <div class="stat-number">
                            <?php echo $active_allocations; ?>
                        </div>

                        <div class="stat-label">
                            Active Room<br>Allocations
                        </div>

                    </a>

                    <!-- Pending Payments -->
                    <a href="admin-payments.php"
                       class="stat-item"
                       title="View payment records">

                        <div class="stat-number">
                            <?php echo $pending_payments; ?>
                        </div>

                        <div class="stat-label">
                            Pending<br>Payments
                        </div>

                    </a>

                </div>

            </div>

            <h3 class="section-heading">Management Overview</h3>

            <!-- Dashboard Cards -->
            <div class="dashboard-grid">

                <!-- Manage Students -->
                <a href="admin-students.php"
                   class="dashboard-card"
                   id="students">

                    <div class="card-icon">👤</div>

                    <h3>Manage Students</h3>

                    <p>
                        View and manage student records and profile information.
                    </p>

                </a>

                <!-- Hostel Applications -->
                <a href="admin-application.php"
                   class="dashboard-card"
                   id="applications">

                    <div class="card-icon">📝</div>

                    <h3>Hostel Applications</h3>

                    <p>
                        Review student applications and approve or reject requests.
                    </p>

                </a>

                <!-- Room / Seat Allocation -->
                <a href="admin-rooms.php"
                   class="dashboard-card"
                   id="rooms">

                    <div class="card-icon">🏠</div>

                    <h3>Room / Seat Allocation</h3>

                    <p>
                        Manage room information and allocate available seats.
                    </p>

                </a>

                <!-- Payment Records -->
                <a href="admin-payments.php"
                   class="dashboard-card"
                   id="payments">

                    <div class="card-icon">💳</div>

                    <h3>Payment Records</h3>

                    <p>
                        View and manage hostel payment records.
                    </p>

                </a>

                <!-- Manage Notices -->
                <a href="admin-notices.php"
                   class="dashboard-card"
                   id="notices">

                    <div class="card-icon">🔔</div>

                    <h3>Manage Notices</h3>

                    <p>
                        Create, update, and publish hostel announcements.
                    </p>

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

            // Log out from Admin Portal only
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
