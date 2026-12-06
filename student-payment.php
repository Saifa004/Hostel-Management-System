
<?php
session_start();

// Check whether the student is logged in
if (!isset($_SESSION["student_id"])) {
    header("Location: student-login.php");
    exit();
}

require_once "db.php";

$student_id = $_SESSION["student_id"];

// Fetch payment records of the logged-in student
$sql = "SELECT Payment_ID, Payment_Type, Amount, Payment_Date,
               Payment_Method, Payment_Status
        FROM payment
        WHERE Student_ID = ?
        ORDER BY Payment_ID DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Payment Records | Hostel Management</title>

    <link rel="stylesheet" href="css/student-dashboard.css">

    <style>
        /* Payment Page */
        .payment-section {
            background-color: white;
            padding: 27px 24px;
            margin-bottom: 22px;
            border-radius: 9px;
            border: 1px solid #E0E6ED;
            border-left: 5px solid #164B78;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        .payment-section h3 {
            color: #164B78;
            font-size: 19px;
            margin-bottom: 15px;
        }

        .payment-section p {
            color: #333;
            font-size: 14px;
            line-height: 1.7;
        }

        /* Payment History Table */
        .payment-table-container {
            width: 100%;
            overflow-x: auto;
            margin-top: 18px;
            border-radius: 8px;
            border: 1px solid #DCE5ED;
        }

        .payment-table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
            background-color: white;
        }

        .payment-table th {
            background-color: #164B78;
            color: white;
            padding: 16px 14px;
            text-align: left;
            font-size: 14px;
            font-weight: bold;
            white-space: nowrap;
        }

        .payment-table td {
            padding: 15px 14px;
            border-bottom: 1px solid #E5EAF0;
            color: #333;
            font-size: 14px;
            text-align: left;
        }

        /* Alternating Row Colors */
        .payment-table tbody tr:nth-child(even) {
            background-color: #F3F6FA;
        }

        .payment-table tbody tr:hover {
            background-color: #E7F0F8;
        }

        .payment-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Payment Status Labels */
        .paid,
        .pending {
            display: inline-block;
            padding: 6px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .paid {
            background-color: #E2F4E8;
            color: #237443;
        }

        .pending {
            background-color: #FFF2D8;
            color: #946600;
        }

        /* No Payment Message */
        .no-payment {
            background-color: #F3F6FA;
            color: #526779;
            padding: 16px;
            border-radius: 7px;
            border: 1px solid #E0E6ED;
        }

        /* Payment Instructions */
        .payment-instructions {
            padding-left: 22px;
            margin-top: 12px;
        }

        .payment-instructions li {
            font-size: 14px;
            line-height: 1.9;
            color: #333;
            padding-left: 4px;
        }

        /* Back Link */
        .back-link {
            display: inline-block;
            margin-top: 5px;
            color: #164B78;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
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

        /* Responsive Table */
        @media (max-width: 768px) {
            .payment-section {
                padding: 20px 15px;
            }

            .payment-table th,
            .payment-table td {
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

            <a href="student-room.php">
                <span class="menu-icon">🏠</span> Room Information
            </a>

            <a href="student-payment.php" class="active" aria-current="page">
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

            <h2>Payment Records</h2>

            <p>View your hostel payment history and payment status.</p>

            <!-- Payment History -->
            <div class="payment-section">

                <h3>Payment History</h3>

                <?php if ($result->num_rows > 0) { ?>

                    <div class="payment-table-container">

                        <table class="payment-table">

                            <thead>
                                <tr>
                                    <th>Payment Type</th>
                                    <th>Amount</th>
                                    <th>Payment Date</th>
                                    <th>Payment Method</th>
                                    <th>Payment Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php while ($row = $result->fetch_assoc()) { ?>

                                    <tr>

                                        <td>
                                            <?php
                                            echo htmlspecialchars($row["Payment_Type"] ?? "N/A");
                                            ?>
                                        </td>

                                        <td>
                                            ৳<?php
                                            echo number_format((float)$row["Amount"], 2);
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo !empty($row["Payment_Date"])
                                                ? htmlspecialchars($row["Payment_Date"])
                                                : "N/A";
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            echo htmlspecialchars($row["Payment_Method"] ?? "N/A");
                                            ?>
                                        </td>

                                        <td>
                                            <?php
                                            $status = $row["Payment_Status"] ?? "Pending";

                                            $status_class =
                                                strtolower($status) === "paid"
                                                ? "paid"
                                                : "pending";
                                            ?>

                                            <span class="<?php echo $status_class; ?>">
                                                <?php echo htmlspecialchars($status); ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php } ?>

                            </tbody>

                        </table>

                    </div>

                <?php } else { ?>

                    <p class="no-payment">
                        No payment records are available yet.
                    </p>

                <?php } ?>

            </div>

            <!-- How to Make a Payment -->
            <div class="payment-section">

                <h3>How to Make a Payment</h3>

                <p>
                    Students are required to make their hostel payments
                    manually through the hostel administration office.
                </p>

                <ol class="payment-instructions">

                    <li>Visit the hostel administration office.</li>

                    <li>Pay your hostel fee to the authorized staff.</li>

                    <li>Collect your payment receipt.</li>

                    <li>
                        Your payment record will be updated by the
                        admin after verification.
                    </li>

                </ol>

            </div>

            <a href="student-dashboard.php" class="back-link">
                &larr; Back to Dashboard
            </a>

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
$stmt->close();
$conn->close();
?>
