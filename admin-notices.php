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

// Handle notice actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    // Publish a new notice
    if ($action === "add") {

        $title = trim($_POST["notice_title"] ?? "");
        $content = trim($_POST["notice_content"] ?? "");
        $publish_date = $_POST["publish_date"] ?? "";

        if ($title === "" || $content === "" || $publish_date === "") {
            $message = "Please fill in all notice fields.";
            $message_type = "error";
        } else {

            $stmt = $conn->prepare(
                "INSERT INTO notice
                 (Notice_Title, Notice_Content, Publish_Date, Admin_ID)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $title,
                $content,
                $publish_date,
                $_SESSION["admin_id"]
            );

            if ($stmt->execute()) {

                $notice_id = $stmt->insert_id;

                // Send notification to all students
                $student_query = $conn->query(
                    "SELECT Student_ID FROM student"
                );

                if ($student_query) {

                    while ($student = $student_query->fetch_assoc()) {

                        createNotification(
                            $conn,
                            "Student",
                            $student["Student_ID"],
                            "New Hostel Notice",
                            "A new notice has been published: " . $title .
                            ". Notice ID: " . $notice_id,
                            "student-notices.php"
                        );
                    }

                    $student_query->free();
                }

                $stmt->close();

                header("Location: admin-notices.php?success=added");
                exit();

            } else {
                $message = "Unable to publish the notice.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }

    // Update an existing notice
    elseif ($action === "update") {

        $notice_id = (int)($_POST["notice_id"] ?? 0);
        $title = trim($_POST["notice_title"] ?? "");
        $content = trim($_POST["notice_content"] ?? "");
        $publish_date = $_POST["publish_date"] ?? "";

        if ($notice_id <= 0 || $title === "" || $content === "" || $publish_date === "") {
            $message = "Please fill in all notice fields.";
            $message_type = "error";
        } else {

            $stmt = $conn->prepare(
                "UPDATE notice
                 SET Notice_Title = ?,
                     Notice_Content = ?,
                     Publish_Date = ?
                 WHERE Notice_ID = ?"
            );

            $stmt->bind_param(
                "sssi",
                $title,
                $content,
                $publish_date,
                $notice_id
            );

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: admin-notices.php?success=updated");
                exit();
            } else {
                $message = "Unable to update the notice.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }

    // Delete a notice
    elseif ($action === "delete") {

        $notice_id = (int)($_POST["notice_id"] ?? 0);

        if ($notice_id > 0) {

            $stmt = $conn->prepare(
                "DELETE FROM notice WHERE Notice_ID = ?"
            );

            $stmt->bind_param("i", $notice_id);

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: admin-notices.php?success=deleted");
                exit();
            } else {
                $message = "Unable to delete the notice.";
                $message_type = "error";
            }

            $stmt->close();
        }
    }
}

// Success messages
if (isset($_GET["success"])) {

    if ($_GET["success"] === "added") {
        $message = "Notice published successfully.";
    } elseif ($_GET["success"] === "updated") {
        $message = "Notice updated successfully.";
    } elseif ($_GET["success"] === "deleted") {
        $message = "Notice deleted successfully.";
    }

    $message_type = "success";
}

// Retrieve notice for editing
$edit_notice = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM notice WHERE Notice_ID = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_result = $stmt->get_result();
    $edit_notice = $edit_result->fetch_assoc();

    $stmt->close();
}

// Retrieve all notices
$result = $conn->query(
    "SELECT * FROM notice ORDER BY Publish_Date DESC, Notice_ID DESC"
);

if (!$result) {
    die("Error retrieving notices: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Notices | Hostel Management</title>

    <link rel="stylesheet" href="css/admin-dashboard.css">

    <style>

        /* Main Manage Notices Heading */
        .content > h2 {
            color: #185C42;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .notice-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 20px;
            overflow-x: auto;
        }

        .notice-container h3 {
            color: #185C42;
            margin-bottom: 10px;
        }

        .notice-container p {
            color: #555;
            margin-bottom: 15px;
        }

        /* Published Notices Table */
        .notice-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            min-width: 650px;
        }

        .notice-table th,
        .notice-table td {
            padding: 13px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        .notice-table th {
            background: #185C42;
            color: white;
        }

        .notice-table tr:hover {
            background: #f5f8f6;
        }

        /* Notice Form */
        .notice-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .form-group label {
            font-weight: bold;
            color: #333;
        }

        .form-group input,
        .form-group textarea {
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
            width: 100%;
            box-sizing: border-box;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        /* Publish / Update Button */
        .notice-btn {
            padding: 11px 18px;
            background: #185C42;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            width: fit-content;
        }

        .notice-btn:hover {
            background: #124832;
        }

        /* Success and Error Messages */
        .message {
            padding: 12px;
            margin-top: 15px;
            border-radius: 5px;
        }

        .success {
            background: #e6f4ea;
            color: #216e39;
        }

        .error {
            background: #fdeaea;
            color: #a12626;
        }

        /* Edit and Delete Actions */
        .action-links {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
        }

        .action-links a {
            text-decoration: none;
            color: #185C42;
            font-weight: bold;
        }

        .delete-btn {
            background: none;
            border: none;
            color: #c62828;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        /* Back to Dashboard */
        .back-link {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            color: #185C42;
            font-weight: bold;
        }

        /* Confirmation Modal */
        .confirmation-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .confirmation-modal.show {
            display: flex;
        }

        .confirmation-box {
            background: #FFFFFF;
            width: 100%;
            max-width: 500px;
            padding: 28px;
            border-radius: 8px;
            border: 1px solid #DDDDDD;
            text-align: center;
        }

        .confirmation-box h3 {
            margin-bottom: 12px;
            font-size: 21px;
        }

        .confirmation-box p {
            color: #555555;
            margin-bottom: 22px;
            line-height: 1.5;
        }

        .confirmation-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        .confirm-action-btn,
        .cancel-action-btn {
            padding: 10px 24px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
        }

        .confirm-action-btn {
            color: white;
            border: none;
        }

        .confirm-action-btn.green {
            background: #185C42;
        }

        .confirm-action-btn.green:hover {
            background: #124832;
        }

        .confirm-action-btn.red {
            background: #D93025;
        }

        .confirm-action-btn.red:hover {
            background: #B3261E;
        }

        .cancel-action-btn {
            background: #F1F1F1;
            color: #333333;
            border: 1px solid #CCCCCC;
        }

        .cancel-action-btn:hover {
            background: #E5E5E5;
        }

        @media (max-width: 768px) {

            .notice-container {
                padding: 15px;
            }

            .notice-btn {
                width: 100%;
            }

            .confirmation-actions {
                flex-direction: column;
            }

            .confirm-action-btn,
            .cancel-action-btn {
                width: 100%;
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

            <a href="admin-payments.php">
                <span class="menu-icon">💳</span>
                Payment Records
            </a>

            <a href="admin-notices.php"
               class="active"
               aria-current="page"
               style="border-left: 4px solid #D9AD45 !important;">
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

            <h2>Manage Notices</h2>

            <?php if ($message !== ""): ?>

                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php endif; ?>

            <!-- Published Notices -->

            <div class="notice-container">

                <h3>Published Notices</h3>

                <p>View, edit, and delete existing hostel notices.</p>

                <table class="notice-table">

                    <thead>
                        <tr>
                            <th>Notice ID</th>
                            <th>Notice Title</th>
                            <th>Notice Content</th>
                            <th>Publish Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($result->num_rows > 0): ?>

                            <?php while ($notice = $result->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars($notice["Notice_ID"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($notice["Notice_Title"]); ?>
                                    </td>

                                    <td>
                                        <?php echo nl2br(htmlspecialchars($notice["Notice_Content"])); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($notice["Publish_Date"]); ?>
                                    </td>

                                    <td>

                                        <div class="action-links">

                                            <a href="admin-notices.php?edit=<?php echo (int)$notice["Notice_ID"]; ?>">
                                                Edit
                                            </a>

                                            <form method="POST"
                                                  action="admin-notices.php"
                                                  class="confirmation-form">

                                                <input type="hidden"
                                                       name="action"
                                                       value="delete">

                                                <input type="hidden"
                                                       name="notice_id"
                                                       value="<?php echo (int)$notice["Notice_ID"]; ?>">

                                                <button type="submit" class="delete-btn">
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5">No notices published yet.</td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <!-- Publish New Notice -->

            <div class="notice-container">

                <h3>
                    <?php echo $edit_notice ? "Edit Notice" : "Publish New Notice"; ?>
                </h3>

                <form method="POST"
                      action="admin-notices.php"
                      class="notice-form confirmation-form">

                    <input type="hidden"
                           name="action"
                           value="<?php echo $edit_notice ? 'update' : 'add'; ?>">

                    <?php if ($edit_notice): ?>

                        <input type="hidden"
                               name="notice_id"
                               value="<?php echo (int)$edit_notice["Notice_ID"]; ?>">

                    <?php endif; ?>

                    <div class="form-group">

                        <label for="notice_title">Notice Title</label>

                        <input
                            type="text"
                            id="notice_title"
                            name="notice_title"
                            maxlength="150"
                            placeholder="Enter notice title"
                            value="<?php echo htmlspecialchars($edit_notice["Notice_Title"] ?? ""); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="notice_content">Notice Content</label>

                        <textarea
                            id="notice_content"
                            name="notice_content"
                            placeholder="Write notice details here..."
                            required
                        ><?php echo htmlspecialchars($edit_notice["Notice_Content"] ?? ""); ?></textarea>

                    </div>

                    <div class="form-group">

                        <label for="publish_date">Publish Date</label>

                        <input
                            type="date"
                            id="publish_date"
                            name="publish_date"
                            value="<?php echo htmlspecialchars($edit_notice["Publish_Date"] ?? date("Y-m-d")); ?>"
                            required
                        >

                    </div>

                    <button type="submit" class="notice-btn">
                        <?php echo $edit_notice ? "Update Notice" : "Publish Notice"; ?>
                    </button>

                    <?php if ($edit_notice): ?>

                        <a href="admin-notices.php">
                            Cancel Editing
                        </a>

                    <?php endif; ?>

                </form>

            </div>

            <a href="admin-dashboard.php" class="back-link">
                ← Back to Dashboard
            </a>

        </section>

    </main>

    <!-- Confirmation Modal -->
    <div class="confirmation-modal" id="confirmationModal">

        <div class="confirmation-box">

            <h3 id="confirmationTitle">Confirm Action</h3>

            <p id="confirmationMessage">
                Are you sure you want to continue?
            </p>

            <div class="confirmation-actions">

                <button type="button"
                        class="cancel-action-btn"
                        id="cancelAction">
                    Cancel
                </button>

                <button type="button"
                        class="confirm-action-btn"
                        id="confirmAction">
                    Confirm
                </button>

            </div>

        </div>

    </div>

    <script>

        const confirmationModal = document.getElementById("confirmationModal");
        const confirmationTitle = document.getElementById("confirmationTitle");
        const confirmationMessage = document.getElementById("confirmationMessage");
        const confirmAction = document.getElementById("confirmAction");
        const cancelAction = document.getElementById("cancelAction");
        const logoutLink = document.getElementById("logoutLink");

        let currentForm = null;
        let currentSubmitter = null;
        let confirmedSubmission = false;
        let isLogoutAction = false;
        let previousFocus = null;

        function openConfirmation(title, message, color) {

            confirmationTitle.textContent = title;
            confirmationMessage.textContent = message;

            confirmAction.className = "confirm-action-btn " + color;

            previousFocus = document.activeElement;

            confirmationModal.classList.add("show");
            confirmAction.focus();
        }

        function closeConfirmation() {

            confirmationModal.classList.remove("show");

            currentForm = null;
            currentSubmitter = null;
            isLogoutAction = false;

            if (previousFocus && typeof previousFocus.focus === "function") {
                previousFocus.focus();
            }
        }

        // Confirmation for notice forms and delete actions
        document.querySelectorAll(".confirmation-form").forEach(function(form) {

            form.addEventListener("submit", function(event) {

                if (confirmedSubmission) {
                    confirmedSubmission = false;
                    return;
                }

                event.preventDefault();

                currentForm = form;
                currentSubmitter = event.submitter;
                isLogoutAction = false;

                const action = form.querySelector('input[name="action"]').value;

                if (action === "add") {

                    openConfirmation(
                        "Publish Notice",
                        "Are you sure you want to publish this notice?",
                        "green"
                    );

                } else if (action === "update") {

                    openConfirmation(
                        "Update Notice",
                        "Are you sure you want to update this notice?",
                        "green"
                    );

                } else if (action === "delete") {

                    openConfirmation(
                        "Delete Notice",
                        "Are you sure you want to permanently delete this notice?",
                        "red"
                    );

                }

            });

        });

        // Logout confirmation
        logoutLink.addEventListener("click", function(event) {

            event.preventDefault();

            currentForm = null;
            currentSubmitter = null;
            isLogoutAction = true;

            openConfirmation(
                "Confirm Logout",
                "Are you sure you want to log out of your Admin Portal?",
                "red"
            );

        });

        // Confirm button
        confirmAction.addEventListener("click", function() {

            if (isLogoutAction) {

                // Log out from Admin Portal only
                window.location.href = "logout.php?portal=admin";
                return;
            }

            if (currentForm) {

                const formToSubmit = currentForm;
                const submitterToUse = currentSubmitter;

                confirmedSubmission = true;

                if (submitterToUse) {
                    formToSubmit.requestSubmit(submitterToUse);
                } else {
                    formToSubmit.requestSubmit();
                }

                closeConfirmation();
            }

        });

        // Cancel button
        cancelAction.addEventListener("click", closeConfirmation);

        // Close when clicking outside the confirmation box
        confirmationModal.addEventListener("click", function(event) {

            if (event.target === confirmationModal) {
                closeConfirmation();
            }

        });

        // Close with Escape key
        document.addEventListener("keydown", function(event) {

            if (event.key === "Escape" &&
                confirmationModal.classList.contains("show")) {

                closeConfirmation();
            }

        });

    </script>

</body>
</html>

<?php
$result->free();
$conn->close();
?>
