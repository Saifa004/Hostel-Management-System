<?php
session_start();
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $admin_id = trim($_POST["admin_id"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT Admin_ID, Admin_Name, Password_Hash
         FROM Admin
         WHERE Admin_ID = ?"
    );

    $stmt->bind_param("s", $admin_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $admin = $result->fetch_assoc();

        if (password_verify($password, $admin["Password_Hash"])) {

            // Set admin session without clearing student session
            $_SESSION["admin_id"] = $admin["Admin_ID"];
            $_SESSION["admin_name"] = $admin["Admin_Name"];

            header("Location: admin-dashboard.php");
            exit();

        } else {
            $error = "Invalid Admin ID or Password.";
        }

    } else {
        $error = "Invalid Admin ID or Password.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login - Hostel Management System</title>

    <link rel="stylesheet" href="css/admin-login.css">
</head>

<body class="admin-login-page">

    <header>
        <h1>Hostel Management System</h1>
        <p>Admin Portal</p>
    </header>

    <main>

        <section class="login-box">

            <div class="login-icon">

                <svg xmlns="http://www.w3.org/2000/svg"
                     width="45"
                     height="45"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>

                </svg>

            </div>

            <div class="welcome">
                <h2>Admin Login</h2>
            </div>

            <?php if (!empty($error)) { ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php } ?>

            <form method="POST" action="">

                <label for="admin_id">Admin ID</label>

                <input
                    type="text"
                    id="admin_id"
                    name="admin_id"
                    placeholder="Enter your Admin ID"
                    required
                >

                <label for="password">Password</label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        id="password"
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

            <div class="back-home">
                <a href="index.html">Back to Home</a>
            </div>

        </section>

    </main>

    <script>
        function togglePassword() {

            const passwordInput = document.getElementById("password");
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