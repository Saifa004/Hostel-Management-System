
<?php
session_start();
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_id = trim($_POST["student_id"] ?? "");
    $student_name = trim($_POST["student_name"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $semester = trim($_POST["semester"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $guardian_name = trim($_POST["guardian_name"] ?? "");
    $guardian_contact = trim($_POST["guardian_contact"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Check required fields
    if (
        $student_id === "" ||
        $student_name === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {
        $error = "Please fill in all required fields.";
    }

    // Check password length
    elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    }

    elseif (strlen($password) > 72) {
        $error = "Password must not exceed 72 characters.";
    }

    // Check password confirmation
    elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    }

    // Validate email
    elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    }

    // Validate phone numbers if provided
    elseif (
        ($phone !== "" && !preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', preg_replace('/[\s-]/', '', $phone))) ||
        ($guardian_contact !== "" && !preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', preg_replace('/[\s-]/', '', $guardian_contact)))
    ) {
        $error = "Please enter a valid Bangladeshi phone number.";
    }

    else {

        // Check whether Student ID already exists
        $check = $conn->prepare(
            "SELECT Student_ID FROM student WHERE Student_ID = ?"
        );

        $check->bind_param("s", $student_id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "This Student ID is already registered.";

        }

        $check->close();

        // Check whether email already exists
        if ($error === "" && $email !== "") {

            $email_check = $conn->prepare(
                "SELECT Student_ID FROM student WHERE Student_Email = ?"
            );

            $email_check->bind_param("s", $email);
            $email_check->execute();

            $email_result = $email_check->get_result();

            if ($email_result->num_rows > 0) {
                $error = "This email is already registered.";
            }

            $email_check->close();
        }

        // Insert student information
        if ($error === "") {

            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO student
                (Student_ID, Student_Name, Student_Department,
                Semester, Student_Email, Phone_Number,
                Guardian_Name, Guardian_Contact, Password_Hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssssssss",
                $student_id,
                $student_name,
                $department,
                $semester,
                $email,
                $phone,
                $guardian_name,
                $guardian_contact,
                $password_hash
            );

            if ($stmt->execute()) {

                // Create student login session
                session_regenerate_id(true);

                $_SESSION["student_id"] = $student_id;
                $_SESSION["student_name"] = $student_name;

                // Redirect to student dashboard
                header("Location: student-dashboard.php");
                exit();

            } else {

                $error = "Registration failed. Please try again.";

            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Registration | Hostel Management</title>

    <link rel="stylesheet" href="css/student-registration.css">
</head>

<body>

    <div class="registration-container">

        <header>
            <h1>Hostel Management System</h1>
            <p>Student Registration Portal</p>
        </header>

        <main>

            <h2>Create Student Account</h2>

            <p class="subtitle">
                Please provide your information to register.
            </p>

            <?php if ($error !== ""): ?>
                <div class="error" role="alert">
                    <strong>Registration Error</strong>
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registrationForm">

                <label for="student_id">Student ID *</label>
                <input
                    type="text"
                    id="student_id"
                    name="student_id"
                    maxlength="30"
                    value="<?php echo htmlspecialchars($student_id ?? ''); ?>"
                    required
                >

                <label for="student_name">Student Name *</label>
                <input
                    type="text"
                    id="student_name"
                    name="student_name"
                    maxlength="100"
                    value="<?php echo htmlspecialchars($student_name ?? ''); ?>"
                    required
                >

                <label for="department">Department</label>
                <input
                    type="text"
                    id="department"
                    name="department"
                    maxlength="50"
                    value="<?php echo htmlspecialchars($department ?? ''); ?>"
                >

                <label for="semester">Semester</label>
                <input
                    type="text"
                    id="semester"
                    name="semester"
                    maxlength="20"
                    value="<?php echo htmlspecialchars($semester ?? ''); ?>"
                >

                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="100"
                    value="<?php echo htmlspecialchars($email ?? ''); ?>"
                >

                <small class="form-hint">
                    Enter a valid email address if you provide one.
                </small>

                <label for="phone">Phone Number</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    maxlength="20"
                    value="<?php echo htmlspecialchars($phone ?? ''); ?>"
                    placeholder="01XXXXXXXXX"
                >

                <label for="guardian_name">Guardian Name</label>
                <input
                    type="text"
                    id="guardian_name"
                    name="guardian_name"
                    maxlength="100"
                    value="<?php echo htmlspecialchars($guardian_name ?? ''); ?>"
                >

                <label for="guardian_contact">Guardian Contact</label>
                <input
                    type="tel"
                    id="guardian_contact"
                    name="guardian_contact"
                    maxlength="20"
                    value="<?php echo htmlspecialchars($guardian_contact ?? ''); ?>"
                    placeholder="01XXXXXXXXX"
                >

                <!-- Password -->
                <label for="password">Password *</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        maxlength="72"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('password', 'eye-icon-1', this)"
                        aria-label="Show password"
                        title="Show password"
                    >

                        <svg id="eye-icon-1"
                             xmlns="http://www.w3.org/2000/svg"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <path d="M3 3l18 18"/>
                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                            <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.8 15.8 0 0 1-3.1 3.9"/>
                            <path d="M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7c1 0 2-.2 2.9-.5"/>

                        </svg>

                    </button>

                </div>

                <small class="form-hint">
                    Password must contain at least 8 characters.
                </small>

                <!-- Confirm Password -->
                <label for="confirm_password">Confirm Password *</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="8"
                        maxlength="72"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword('confirm_password', 'eye-icon-2', this)"
                        aria-label="Show password"
                        title="Show password"
                    >

                        <svg id="eye-icon-2"
                             xmlns="http://www.w3.org/2000/svg"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">

                            <path d="M3 3l18 18"/>
                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                            <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.8 15.8 0 0 1-3.1 3.9"/>
                            <path d="M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7c1 0 2-.2 2.9-.5"/>

                        </svg>

                    </button>

                </div>

                <button type="submit">Register</button>

            </form>

            <p class="login-link">
                Already have an account?
                <a href="student-login.php">Login</a>
            </p>

            <p class="back-home">
                <a href="index.html">Back to Home</a>
            </p>

        </main>

    </div>

    <script>

        // Show / Hide Password
        function togglePassword(inputId, iconId, button) {

            const passwordInput = document.getElementById(inputId);
            const eyeIcon = document.getElementById(iconId);

            if (passwordInput.type === "password") {

                passwordInput.type = "text";

                // Open eye icon
                eyeIcon.innerHTML = `
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                    <circle cx="12" cy="12" r="3"/>
                `;

                button.setAttribute("aria-label", "Hide password");
                button.setAttribute("title", "Hide password");

            } else {

                passwordInput.type = "password";

                // Slashed eye icon
                eyeIcon.innerHTML = `
                    <path d="M3 3l18 18"/>
                    <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                    <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.8 15.8 0 0 1-3.1 3.9"/>
                    <path d="M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7c1 0 2-.2 2.9-.5"/>
                `;

                button.setAttribute("aria-label", "Show password");
                button.setAttribute("title", "Show password");
            }
        }

        // Check whether passwords match before submitting
        document.getElementById("registrationForm").addEventListener("submit", function(event) {

            const password = document.getElementById("password").value;
            const confirmPassword = document.getElementById("confirm_password").value;

            if (password !== confirmPassword) {
                event.preventDefault();
                alert("Passwords do not match. Please check again.");
            }

        });

    </script>

</body>
</html> 