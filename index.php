
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hostel Management System</title>

    <link rel="stylesheet" href="css/homepage.css">
</head>

<body>

    <div class="page-container">

        <header class="hero">

            <div class="hero-content">
                <div class="logo">HMS</div>

                <div class="gold-line"></div>

                <h1>Hostel Management System</h1>

                <p>Student Accommodation & Management Portal</p>
            </div>

        </header>

        <main class="main-content">

            <h2>Sign In</h2>

            <p class="subtitle">
                Select your account type to continue.
            </p>

            <section class="portal-container">

                <a href="student-login.php" class="portal-card">

                    <div class="portal-icon student-icon">
                        🎓
                    </div>

                    <h3>Current Student</h3>

                    <p>Student ID & Password</p>

                    <span>Continue →</span>

                </a>

                <a href="student-registration.php" class="portal-card">

                    <div class="portal-icon signup-icon">
                        👩‍🎓
                    </div>

                    <h3>New Student</h3>

                    <p>Register for a student account</p>

                    <span>Sign Up →</span>

                </a>

                <a href="admin-login.php" class="portal-card">

                    <div class="portal-icon admin-icon">
                        🛡️
                    </div>

                    <h3>Hostel Admin</h3>

                    <p>Administration Login</p>

                    <span>Continue →</span>

                </a>

            </section>

        </main>

        <?php include "footer.php"; ?>

    </div>

</body>
</html> 