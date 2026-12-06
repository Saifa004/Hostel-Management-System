<?php 
session_start();

// Check whether the student is logged in
if (!isset($_SESSION["student_id"])) {
    header("Location: student-login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Rules & Regulations | Hostel Management System</title>

    <link rel="stylesheet" href="css/student-dashboard.css">

    <style>
        /* General Content */
        .support-intro {
            color: #555;
            font-size: 14px;
            line-height: 1.7;
            margin-top: 10px;
        }

        .support-section {
            background-color: #FFFFFF;
            border: 1px solid #E0E6ED;
            border-radius: 9px;
            padding: 22px;
            margin-top: 22px;
            box-shadow: 0 3px 9px rgba(0, 0, 0, 0.04);
        }

        .support-section h3 {
            color: #164B78;
            font-size: 19px;
            margin-bottom: 12px;
        }

        .support-description {
            color: #666;
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 18px;
        }

        /* Rules */
        .rule-item {
            border: 1px solid #E0E6ED;
            border-left: 4px solid #164B78;
            background-color: #F8FAFC;
            border-radius: 6px;
            padding: 15px;
            margin-top: 12px;
        }

        .rule-item h4 {
            color: #164B78;
            font-size: 15px;
            margin-bottom: 7px;
        }

        .rule-item p {
            color: #444;
            font-size: 13px;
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

        @media (max-width: 768px) {
            .support-section {
                padding: 18px 15px;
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

            <a href="student-notices.php">
                <span class="menu-icon">🔔</span> Notices
            </a>

            <a href="student-rules.php" class="active" aria-current="page">
                <span class="menu-icon">📖</span> Rules & Regulations
            </a>

            <a href="#" class="logout-link" id="logoutLink">
                <span class="menu-icon">↪</span> Logout
            </a>

        </aside>

        <!-- Main Content -->
        <section class="content">

            <div class="dashboard-card">

                <h2>Rules & Regulations</h2>

                <p class="support-intro">
                    Read the important hostel rules and regulations to help
                    maintain a safe, clean and disciplined living environment.
                </p>

                <!-- Rules and Regulations -->
                <div class="support-section">

                    <h3>📖 Hostel Rules & Regulations</h3>

                    <p class="support-description">
                        All students are expected to follow hostel guidelines
                        and maintain a respectful and disciplined environment.
                    </p>

                    <div class="rule-item">
                        <h4>1. General Conduct</h4>
                        <p>
                            Students should maintain discipline, behave respectfully
                            with others and follow instructions issued by the
                            hostel administration.
                        </p>
                    </div>

                    <div class="rule-item">
                        <h4>2. Room Cleanliness</h4>
                        <p>
                            Students should keep their rooms clean and take proper
                            care of hostel furniture and property.
                        </p>
                    </div>

                    <div class="rule-item">
                        <h4>3. Security</h4>
                        <p>
                            Students should follow hostel security procedures and
                            cooperate with the hostel administration.
                        </p>
                    </div>

                    <div class="rule-item">
                        <h4>4. Hostel Facilities</h4>
                        <p>
                            Shared facilities should be used responsibly. Students
                            should avoid damaging hostel property.
                        </p>
                    </div>

                    <div class="rule-item">
                        <h4>5. Payment Responsibilities</h4>
                        <p>
                            Students should complete hostel payments within the
                            deadlines communicated by the administration.
                        </p>
                    </div>

                    <div class="rule-item">
                        <h4>6. Hostel Entry and Curfew</h4>
                        <p>
                            Students should return to the hostel by 10:00 PM.
                            Late entry should follow the hostel authority's
                            permission and instructions.
                        </p>
                    </div>

                    <p class="support-description" style="margin-top: 15px; margin-bottom: 0;">
                        Note: These are general guidelines. The official hostel
                        rules and instructions issued by the administration
                        should always be followed.
                    </p>

                </div>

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

    <!-- JavaScript -->
    <script>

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
