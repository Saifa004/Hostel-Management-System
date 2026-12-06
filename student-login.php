<?php
session_start();
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_id = strtoupper(trim($_POST["student_id"]));
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT Student_ID, Student_Name, Password_Hash
         FROM Student
         WHERE Student_ID = ?"
    );

    $stmt->bind_param("s", $student_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $student = $result->fetch_assoc();

        if (password_verify($password, $student["Password_Hash"])) {

            // Set student session without clearing admin session
            $_SESSION["student_id"] = $student["Student_ID"];
            $_SESSION["student_name"] = $student["Student_Name"];

            header("Location: student-dashboard.php");
            exit();

        } else {
            $error = "Invalid Student ID or Password.";
        }

    } else {
        $error = "Invalid Student ID or Password.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Login | Hostel Management</title>

    <link rel="stylesheet" href="css/student-login.css">
</head>

<body class="student-login-page">

    <header>
        <h1>Hostel Management System</h1>
        <p>Student Portal</p>
    </header>

    <main>

        <section class="login-box">

            <div class="login-icon">
                <svg xmlns="http://www.w3.org/2000/svg"
                     width="42" height="42"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                </svg>
            </div>

            <section class="welcome">
                <h2>Student Login</h2>
            </section>

            <?php if ($error != ""): ?>
                <p class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="">

                <label for="student-id">Student ID</label>

                <input
                    type="text"
                    id="student-id"
                    name="student_id"
                    placeholder="Enter your Student ID"
                    required
                >

                <label for="student-password">Password</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        id="student-password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                        aria-label="Show password"
                        title="Show password"
                    >
                        <svg id="eye-icon"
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

                <button type="submit">Login</button>

            </form>

            <p class="back-home">
                <a href="index.html">Back to Home</a>
            </p>

        </section>

    </main>

    <script>
        function togglePassword() {

            const passwordInput = document.getElementById("student-password");
            const eyeIcon = document.getElementById("eye-icon");
            const toggleButton = document.querySelector(".toggle-password");

            if (passwordInput.type === "password") {

                passwordInput.type = "text";

                eyeIcon.innerHTML = `
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                    <circle cx="12" cy="12" r="3"/>
                `;

                toggleButton.setAttribute("aria-label", "Hide password");
                toggleButton.setAttribute("title", "Hide password");

            } else {

                passwordInput.type = "password";

                eyeIcon.innerHTML = `
                    <path d="M3 3l18 18"/>
                    <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                    <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.8 15.8 0 0 1-3.1 3.9"/>
                    <path d="M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7c1 0 2-.2 2.9-.5"/>
                `;

                toggleButton.setAttribute("aria-label", "Show password");
                toggleButton.setAttribute("title", "Show password");
            }
        }
    </script>

</body>
</html>