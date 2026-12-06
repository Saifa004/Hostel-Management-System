<?php
session_start();

// Check whether admin is logged in
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin-login.php");
    exit();
}

require_once "db.php";
require_once "notification-functions.php";

$message = "";
$message_type = "";

// Generate CSRF token
if (empty($_SESSION["payment_csrf"])) {
    $_SESSION["payment_csrf"] = bin2hex(random_bytes(32));
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Verify CSRF token
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["payment_csrf"], $_POST["csrf_token"])
    ) {
        $message = "Invalid request. Please try again.";
        $message_type = "error";
    }

    // Add new payment record
    elseif (isset($_POST["add_payment"])) {

        $student_id = trim($_POST["student_id"] ?? "");
        $payment_type = $_POST["payment_type"] ?? "";
        $amount = $_POST["amount"] ?? "";
        $payment_date = $_POST["payment_date"] ?? "";
        $payment_method = $_POST["payment_method"] ?? "";
        $payment_status = $_POST["payment_status"] ?? "";

        $valid_types = ["Room Fee", "Meal Fee"];
        $valid_methods = ["Cash", "Bank Transfer"];
        $valid_statuses = ["Paid", "Pending"];

        // Validate inputs
        if (
            $student_id == "" ||
            !in_array($payment_type, $valid_types, true) ||
            !is_numeric($amount) ||
            (float)$amount <= 0 ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $payment_date) ||
            !in_array($payment_method, $valid_methods, true) ||
            !in_array($payment_status, $valid_statuses, true)
        ) {
            $message = "Please enter valid payment information.";
            $message_type = "error";

        } else {

            // Verify student exists
            $check = $conn->prepare(
                "SELECT Student_ID, Student_Name
                 FROM student
                 WHERE Student_ID = ?"
            );

            $check->bind_param("s", $student_id);
            $check->execute();

            $student_result = $check->get_result();
            $student_data = $student_result->fetch_assoc();

            if (!$student_data) {

                $message = "Selected student was not found.";
                $message_type = "error";

            } else {

                // Insert payment record
                $insert = $conn->prepare(
                    "INSERT INTO payment
                    (Student_ID, Payment_Type, Amount, Payment_Date,
                     Payment_Method, Payment_Status)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $amount = (float)$amount;

                $insert->bind_param(
                    "ssdsss",
                    $student_id,
                    $payment_type,
                    $amount,
                    $payment_date,
                    $payment_method,
                    $payment_status
                );

                if ($insert->execute()) {

                    $payment_id = $insert->insert_id;

                    $message = "New payment record added successfully.";
                    $message_type = "success";

                    // Notify the selected student
                    $notification_message =
                        "A new " . $payment_type .
                        " payment record of ৳" .
                        number_format($amount, 2) .
                        " has been added. Payment ID: " .
                        $payment_id .
                        ". Status: " . $payment_status . ".";

                    createNotification(
                        $conn,
                        "Student",
                        $student_id,
                        "New Payment Record",
                        $notification_message,
                        "student-payment.php"
                    );

                } else {

                    $message = "Unable to add payment record.";
                    $message_type = "error";
                }

                $insert->close();
            }

            $check->close();
        }
    }

    // Mark pending payment as paid
    elseif (isset($_POST["mark_paid"])) {

        $payment_id = filter_var(
            $_POST["payment_id"] ?? "",
            FILTER_VALIDATE_INT
        );

        if ($payment_id === false || $payment_id === null || $payment_id < 1) {

            $message = "Invalid payment ID.";
            $message_type = "error";

        } else {

            // Get payment details before updating
            $payment_check = $conn->prepare(
                "SELECT Student_ID, Payment_Type, Amount
                 FROM payment
                 WHERE Payment_ID = ?
                 AND Payment_Status = 'Pending'"
            );

            $payment_check->bind_param("i", $payment_id);
            $payment_check->execute();

            $payment_result = $payment_check->get_result();
            $payment_data = $payment_result->fetch_assoc();

            $payment_check->close();

            if (!$payment_data) {

                $message = "Payment was already updated or the record was not found.";
                $message_type = "error";

            } else {

                // Update payment status
                $update = $conn->prepare(
                    "UPDATE payment
                     SET Payment_Status = 'Paid'
                     WHERE Payment_ID = ?
                     AND Payment_Status = 'Pending'"
                );

                $update->bind_param("i", $payment_id);
                $update->execute();

                if ($update->affected_rows > 0) {

                    $message = "Payment status successfully updated to Paid.";
                    $message_type = "success";

                    // Notify the student about the payment status update
                    $notification_message =
                        "Your " . $payment_data["Payment_Type"] .
                        " payment of ৳" .
                        number_format((float)$payment_data["Amount"], 2) .
                        " has been marked as Paid. Payment ID: " .
                        $payment_id . ".";

                    createNotification(
                        $conn,
                        "Student",
                        $payment_data["Student_ID"],
                        "Payment Status Updated",
                        $notification_message,
                        "student-payment.php"
                    );

                } else {

                    $message = "Unable to update payment status.";
                    $message_type = "error";
                }

                $update->close();
            }
        }
    }
}

// Retrieve student records for dropdown
$students = $conn->query(
    "SELECT Student_ID, Student_Name
     FROM student
     ORDER BY Student_Name ASC"
);

// Retrieve payment records
$stmt = $conn->prepare(
    "SELECT p.Payment_ID, p.Student_ID, s.Student_Name,
            p.Payment_Type, p.Amount, p.Payment_Date,
            p.Payment_Method, p.Payment_Status
     FROM payment p
     INNER JOIN student s ON p.Student_ID = s.Student_ID
     ORDER BY p.Payment_ID DESC"
);

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Payment Records | Hostel Management System</title>

    <link rel="stylesheet" href="css/admin-dashboard.css">

    <style>

        /* Payment Section */
        .payment-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 20px;
            border: 1px solid #E0E8E2;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        .payment-section h3 {
            color: #185C42;
            font-size: 19px;
            margin-bottom: 10px;
        }

        .payment-description {
            color: #555;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 18px;
        }

        /* Payment History Table */
        .payment-table-container {
            width: 100%;
            overflow-x: auto;
        }

        .payment-table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 14px;
        }

        .payment-table th,
        .payment-table td {
            padding: 13px 12px;
            border-bottom: 1px solid #E0E8E2;
            text-align: center;
        }

        .payment-table th {
            background-color: #185C42;
            color: white;
            font-weight: bold;
            white-space: nowrap;
        }

        .payment-table tbody tr:nth-child(even) {
            background-color: #F5F8F6;
        }

        .payment-table tbody tr:hover {
            background-color: #EAF2ED;
        }

        /* Payment Status */
        .paid {
            color: #185C42;
            font-weight: bold;
        }

        .pending {
            color: #946200;
            font-weight: bold;
        }

        /* Add Payment Form */
        .payment-form {
            margin-top: 20px;
            padding: 22px;
            background: #F5F8F6;
            border-radius: 8px;
            border: 1px solid #E0E8E2;
        }

        .payment-form label {
            display: block;
            margin-top: 15px;
            margin-bottom: 6px;
            font-weight: bold;
            font-size: 14px;
            color: #185C42;
        }

        .payment-form input,
        .payment-form select {
            width: 100%;
            padding: 11px;
            border: 1px solid #CBD5D0;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 14px;
            background: white;
        }

        .payment-form input:focus,
        .payment-form select:focus {
            outline: none;
            border-color: #185C42;
        }

        /* Buttons */
        .add-payment-btn,
        .mark-paid-btn {
            padding: 11px 18px;
            background-color: #247A4B;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .add-payment-btn {
            margin-top: 20px;
        }

        .add-payment-btn:hover,
        .mark-paid-btn:hover {
            background-color: #195F39;
        }

        .mark-paid-btn {
            padding: 8px 12px;
            white-space: nowrap;
        }

        /* Messages */
        .success-message,
        .error-message {
            padding: 13px 16px;
            border-radius: 6px;
            margin: 18px 0;
            font-size: 14px;
        }

        .success-message {
            color: #185C42;
            background: #E5F4E9;
            border: 1px solid #B9DDC4;
        }

        .error-message {
            color: #A3262E;
            background: #FCEBEC;
            border: 1px solid #F2C4C7;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 25px;
            color: #666;
            background: #F5F8F6;
        }

        /* Completed Label */
        .completed-label {
            color: #185C42;
            font-weight: bold;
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

        /* Main Page Heading */
        .section-heading {
            color: #185C42;
            font-size: 25px;
            margin-bottom: 15px;
        }

        /* Student Verification */
        .student-verification {
            font-size: 13px;
            color: #185C42;
            margin-top: 8px;
            line-height: 1.5;
        }

        /* Confirmation Modal */
        .confirmation-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .confirmation-overlay.show {
            display: flex;
        }

        .confirmation-box {
            background: #FFFFFF;
            width: 100%;
            max-width: 500px;
            padding: 30px 32px;
            border: 1px solid #E0E6E2;
            border-radius: 8px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
        }

        .confirmation-box h3 {
            color: #247A4B;
            font-size: 21px;
            margin: 0 0 13px;
        }

        .confirmation-box h3.logout-heading {
            color: #D93025;
        }

        .confirmation-box p {
            color: #444444;
            font-size: 15px;
            line-height: 1.8;
            margin: 0 0 25px;
            white-space: pre-line;
        }

        .confirmation-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .confirmation-actions button {
            padding: 10px 20px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        .cancel-confirmation {
            background: #F1F1F1;
            color: #333333;
            border: 1px solid #D5D5D5;
        }

        .cancel-confirmation:hover {
            background: #E5E5E5;
        }

        .confirm-action-btn {
            background: #247A4B;
            color: white;
            border: 1px solid #247A4B;
        }

        .confirm-action-btn:hover {
            background: #195F39;
        }

        .confirm-action-btn.logout-confirm-btn {
            background: #D93025;
            border-color: #D93025;
        }

        .confirm-action-btn.logout-confirm-btn:hover {
            background: #B9251C;
        }

        /* Responsive Design */
        @media (max-width: 768px) {

            .payment-section {
                padding: 18px;
            }

            .payment-form {
                padding: 16px;
            }

            .confirmation-box {
                padding: 25px 22px;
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

            <a href="admin-payments.php"
               class="active"
               aria-current="page"
               style="border-left: 4px solid #D9AD45 !important;">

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
            <h2 class="section-heading">Payment Records</h2>

            <!-- Success or Error Message -->
            <?php if ($message != ""): ?>

                <div class="<?php echo $message_type == 'success' ? 'success-message' : 'error-message'; ?>">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </div>

            <?php endif; ?>

            <!-- Payment History -->
            <div class="payment-section">

                <h3>Payment History</h3>

                <p class="payment-description">
                    View all recorded hostel payments and update pending payment statuses.
                </p>

                <?php if ($result->num_rows > 0): ?>

                    <div class="payment-table-container">

                        <table class="payment-table">

                            <thead>
                                <tr>
                                    <th>Payment ID</th>
                                    <th>Student ID</th>
                                    <th>Student Name</th>
                                    <th>Payment Type</th>
                                    <th>Amount</th>
                                    <th>Payment Date</th>
                                    <th>Payment Method</th>
                                    <th>Payment Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php while ($row = $result->fetch_assoc()): ?>

                                    <?php
                                    $status = strtolower($row["Payment_Status"] ?? "");
                                    ?>

                                    <tr>

                                        <td>
                                            <?php echo htmlspecialchars($row["Payment_ID"], ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["Student_ID"], ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["Student_Name"], ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["Payment_Type"] ?? "Not Specified", ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td>
                                            ৳<?php echo number_format((float)$row["Amount"], 2); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["Payment_Date"] ?? "Not Available", ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars($row["Payment_Method"] ?? "Not Available", ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td class="<?php echo htmlspecialchars($status, ENT_QUOTES, "UTF-8"); ?>">
                                            <?php echo htmlspecialchars(ucfirst($status), ENT_QUOTES, "UTF-8"); ?>
                                        </td>

                                        <td>

                                            <?php if ($status == "pending"): ?>

                                                <form method="POST" class="confirmation-form">

                                                    <input
                                                        type="hidden"
                                                        name="payment_id"
                                                        value="<?php echo (int)$row["Payment_ID"]; ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?php echo htmlspecialchars($_SESSION["payment_csrf"], ENT_QUOTES, "UTF-8"); ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="mark_paid"
                                                        class="mark-paid-btn"
                                                    >
                                                        Mark as Paid
                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <span class="completed-label">
                                                    Completed
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty-state">
                        No payment records are available.
                    </div>

                <?php endif; ?>

            </div>

            <!-- Add Payment Form -->
            <div class="payment-section">

                <h3>Add Payment Record</h3>

                <p class="payment-description">
                    Enter student payment information to create a new payment record.
                </p>

                <form method="POST" class="payment-form confirmation-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION["payment_csrf"], ENT_QUOTES, "UTF-8"); ?>"
                    >

                    <label>Student</label>

                    <select name="student_id" id="studentSelect" required>

                        <option value="">Select Student</option>

                        <?php if ($students && $students->num_rows > 0): ?>

                            <?php while ($student = $students->fetch_assoc()): ?>

                                <option
                                    value="<?php echo htmlspecialchars($student["Student_ID"], ENT_QUOTES, "UTF-8"); ?>"
                                    data-name="<?php echo htmlspecialchars($student["Student_Name"], ENT_QUOTES, "UTF-8"); ?>"
                                >
                                    <?php
                                    echo htmlspecialchars(
                                        $student["Student_ID"] . " - " .
                                        $student["Student_Name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>
                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                    <p id="studentVerification" class="student-verification">
                        Select a student to verify their information.
                    </p>

                    <label>Payment Type</label>

                    <select name="payment_type" required>
                        <option value="">Select Payment Type</option>
                        <option value="Room Fee">Room Fee</option>
                        <option value="Meal Fee">Meal Fee</option>
                    </select>

                    <label>Amount (৳)</label>

                    <input
                        type="number"
                        name="amount"
                        min="0.01"
                        step="0.01"
                        placeholder="Enter amount"
                        required
                    >

                    <label>Payment Date</label>

                    <input
                        type="date"
                        name="payment_date"
                        required
                    >

                    <label>Payment Method</label>

                    <select name="payment_method" required>
                        <option value="">Select Payment Method</option>
                        <option value="Cash">Cash</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>

                    <label>Payment Status</label>

                    <select name="payment_status" required>
                        <option value="">Select Payment Status</option>
                        <option value="Paid">Paid</option>
                        <option value="Pending">Pending</option>
                    </select>

                    <button
                        type="submit"
                        name="add_payment"
                        class="add-payment-btn"
                    >
                        Add Payment
                    </button>

                </form>

            </div>

            <a href="admin-dashboard.php" class="back-link">
                ← Back to Dashboard
            </a>

        </section>

    </main>

    <!-- Confirmation Modal -->
    <div class="confirmation-overlay" id="confirmationModal">

        <div class="confirmation-box" role="dialog" aria-modal="true"
             aria-labelledby="confirmationTitle"
             aria-describedby="confirmationMessage">

            <h3 id="confirmationTitle">Confirm Action</h3>

            <p id="confirmationMessage">
                Are you sure you want to continue?
            </p>

            <div class="confirmation-actions">

                <button
                    type="button"
                    class="cancel-confirmation"
                    id="cancelConfirmation"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="confirm-action-btn"
                    id="confirmAction"
                >
                    Confirm
                </button>

            </div>

        </div>

    </div>

    <script>

        const confirmationModal = document.getElementById("confirmationModal");
        const confirmationTitle = document.getElementById("confirmationTitle");
        const confirmationMessage = document.getElementById("confirmationMessage");
        const cancelConfirmation = document.getElementById("cancelConfirmation");
        const confirmAction = document.getElementById("confirmAction");
        const logoutLink = document.getElementById("logoutLink");

        const studentSelect = document.getElementById("studentSelect");
        const studentVerification = document.getElementById("studentVerification");

        let currentForm = null;
        let currentSubmitter = null;
        let currentAction = "";
        let previousFocus = null;
        let confirmedSubmission = false;

        // Display selected student's information
        studentSelect.addEventListener("change", function() {

            const selectedOption =
                studentSelect.options[studentSelect.selectedIndex];

            if (studentSelect.value !== "") {

                const studentName = selectedOption.dataset.name;
                const studentId = selectedOption.value;

                studentVerification.textContent =
                    "Selected Student: " + studentName +
                    " | Student ID: " + studentId;

            } else {

                studentVerification.textContent =
                    "Select a student to verify their information.";

            }

        });

        // Open confirmation modal
        function openConfirmation(title, message, action, isLogout = false) {

            previousFocus = document.activeElement;

            currentAction = action;

            confirmationTitle.textContent = title;
            confirmationMessage.textContent = message;

            confirmationTitle.classList.toggle("logout-heading", isLogout);
            confirmAction.classList.toggle("logout-confirm-btn", isLogout);

            confirmationModal.classList.add("show");

            cancelConfirmation.focus();
        }

        // Close confirmation modal
        function closeConfirmation() {

            confirmationModal.classList.remove("show");

            currentForm = null;
            currentSubmitter = null;
            currentAction = "";

            if (previousFocus) {
                previousFocus.focus();
            }
        }

        // Handle payment forms
        document.querySelectorAll(".confirmation-form").forEach(function(form) {

            form.addEventListener("submit", function(event) {

                // Allow submission after confirmation
                if (confirmedSubmission) {
                    confirmedSubmission = false;
                    return;
                }

                event.preventDefault();

                currentForm = form;
                currentSubmitter = event.submitter;

                // Mark as Paid confirmation
                if (currentSubmitter && currentSubmitter.name === "mark_paid") {

                    openConfirmation(
                        "Confirm Payment Status",
                        "Have you received and verified this payment? Its status will be changed to Paid.",
                        "payment"
                    );

                }

                // Add Payment confirmation
                else {

                    const selectedOption =
                        studentSelect.options[studentSelect.selectedIndex];

                    if (!studentSelect.value) {
                        alert("Please select a student first.");
                        return;
                    }

                    const studentId = selectedOption.value;
                    const studentName = selectedOption.dataset.name;

                    const paymentType =
                        form.querySelector('[name="payment_type"]').value;

                    const amount =
                        form.querySelector('[name="amount"]').value;

                    const paymentDate =
                        form.querySelector('[name="payment_date"]').value;

                    const paymentMethod =
                        form.querySelector('[name="payment_method"]').value;

                    const paymentStatus =
                        form.querySelector('[name="payment_status"]').value;

                    const details =
                        "Please verify the following payment details:\n\n" +
                        "Student Name: " + studentName + "\n" +
                        "Student ID: " + studentId + "\n" +
                        "Payment Type: " + paymentType + "\n" +
                        "Amount: ৳" + Number(amount).toFixed(2) + "\n" +
                        "Payment Date: " + paymentDate + "\n" +
                        "Payment Method: " + paymentMethod + "\n" +
                        "Payment Status: " + paymentStatus + "\n\n" +
                        "Are these details correct?";

                    openConfirmation(
                        "Confirm Payment Details",
                        details,
                        "payment"
                    );

                }

            });

        });

        // Logout confirmation
        logoutLink.addEventListener("click", function(event) {

            event.preventDefault();

            currentForm = null;
            currentSubmitter = null;

            openConfirmation(
                "Confirm Logout",
                "Are you sure you want to log out of your Admin Portal?",
                "logout",
                true
            );

        });

        // Confirm action
        confirmAction.addEventListener("click", function() {

            if (currentAction === "logout") {

                // Log out from Admin Portal only
                window.location.href = "logout.php?portal=admin";

            } else if (currentAction === "payment" && currentForm) {

                const formToSubmit = currentForm;
                const submitButton = currentSubmitter;

                confirmedSubmission = true;

                closeConfirmation();

                if (submitButton) {
                    formToSubmit.requestSubmit(submitButton);
                } else {
                    formToSubmit.requestSubmit();
                }

            }

        });

        // Cancel action
        cancelConfirmation.addEventListener("click", function() {
            closeConfirmation();
        });

        // Close modal when clicking outside the box
        confirmationModal.addEventListener("click", function(event) {

            if (event.target === confirmationModal) {
                closeConfirmation();
            }

        });

        // Close modal with Escape key
        document.addEventListener("keydown", function(event) {

            if (
                event.key === "Escape" &&
                confirmationModal.classList.contains("show")
            ) {
                closeConfirmation();
            }

        });

    </script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
