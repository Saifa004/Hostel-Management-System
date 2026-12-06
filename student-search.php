
<?php
session_start();

require_once "db.php";

// Check student login
if (!isset($_SESSION["student_id"])) {
    header("Location: student-login.php");
    exit();
}

$student_id = $_SESSION["student_id"];
$search = trim($_GET["q"] ?? "");
$searchText = strtolower($search);
$like = "%" . $search . "%";

// Enable database error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Determine search category
$category = "keyword";

if (strpos($searchText, "notice") !== false) {
    $category = "notice";
}
elseif (
    strpos($searchText, "application") !== false ||
    strpos($searchText, "accommodation") !== false
) {
    $category = "application";
}
elseif (
    strpos($searchText, "room") !== false ||
    strpos($searchText, "seat") !== false ||
    strpos($searchText, "allocation") !== false ||
    strpos($searchText, "available") !== false
) {
    $category = "room";
}
elseif (strpos($searchText, "payment") !== false) {
    $category = "payment";
}

// Initialize result arrays
$applications = [];
$allocations = [];
$availableRooms = [];
$payments = [];
$notices = [];

$errorMessage = "";

// Search database
try {

    if ($search !== "") {

        // 1. Application Search
        if ($category === "application") {

            $sql = "SELECT Application_ID, Application_Date,
                           Application_Type, Application_Status,
                           Admin_Remarks
                    FROM application
                    WHERE Student_ID = ?
                    ORDER BY Application_ID DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $student_id);
            $stmt->execute();

            $applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }


        // 2. Room Search
        elseif ($category === "room") {

            // Student's room allocation records
            $sql = "SELECT a.Allocation_ID, a.Allocation_Date,
                           a.Allocation_Status, r.Room_Number,
                           r.Floor, r.Room_Capacity, r.Available_Seats
                    FROM allocation a
                    INNER JOIN room r ON a.Room_ID = r.Room_ID
                    WHERE a.Student_ID = ?
                    ORDER BY a.Allocation_ID DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $student_id);
            $stmt->execute();

            $allocations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();


            // Available rooms
            $sql = "SELECT Room_Number, Floor, Room_Capacity,
                           Current_Student, Available_Seats
                    FROM room
                    WHERE Available_Seats > 0
                    ORDER BY Room_Number";

            $stmt = $conn->prepare($sql);
            $stmt->execute();

            $availableRooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }


        // 3. Payment Search
        elseif ($category === "payment") {

            $sql = "SELECT Payment_ID, Payment_Type, Amount,
                           Payment_Date, Payment_Method,
                           Payment_Status
                    FROM payment
                    WHERE Student_ID = ?
                    ORDER BY Payment_ID DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $student_id);
            $stmt->execute();

            $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }


        // 4. Notice Search
        elseif ($category === "notice") {

            // Display all published notices
            $sql = "SELECT Notice_ID, Notice_Title,
                           Notice_Content, Publish_Date
                    FROM notice
                    ORDER BY Publish_Date DESC";

            $stmt = $conn->prepare($sql);
            $stmt->execute();

            $notices = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }


        // 5. General Keyword Search
        else {

            // Search notice title and content
            $sql = "SELECT Notice_ID, Notice_Title,
                           Notice_Content, Publish_Date
                    FROM notice
                    WHERE Notice_Title LIKE ?
                       OR Notice_Content LIKE ?
                    ORDER BY Publish_Date DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $like, $like);
            $stmt->execute();

            $notices = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }
    }

} catch (mysqli_sql_exception $e) {
    $errorMessage = "Database error: " . $e->getMessage();
}


// Safely display database information
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}


// Count results
$totalResults = count($applications)
              + count($allocations)
              + count($availableRooms)
              + count($payments)
              + count($notices);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Search Results - Student Portal</title>

    <link rel="stylesheet" href="css/student-dashboard.css">

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #F3F6FA;
            color: #333;
        }

        .search-container {
            width: 90%;
            max-width: 1100px;
            margin: 35px auto;
        }

        .search-heading {
            color: #164B78;
            margin-bottom: 10px;
            font-size: 25px;
        }

        .search-description {
            margin-bottom: 25px;
            font-size: 14px;
        }

        .search-count {
            margin-bottom: 20px;
            font-size: 14px;
        }

        .result-section {
            background: white;
            padding: 22px;
            margin-bottom: 22px;
            border-radius: 9px;
            border: 1px solid #E0E6ED;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }

        .result-section h2 {
            color: #164B78;
            font-size: 19px;
            margin-bottom: 15px;
        }

        .result-item {
            padding: 13px;
            border: 1px solid #E5EAF0;
            border-radius: 6px;
            margin-bottom: 10px;
            line-height: 1.8;
            font-size: 14px;
        }

        .result-item:last-child {
            margin-bottom: 0;
        }

        .result-item strong {
            color: #164B78;
        }

        .no-results {
            background: white;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
            color: #555;
        }

        .error-message {
            background: #FCEAEA;
            color: #A52A2A;
            border: 1px solid #EBC0C0;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            overflow-wrap: anywhere;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 22px;
            color: #164B78;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        @media(max-width: 600px) {

            .search-container {
                width: 94%;
                margin: 22px auto;
            }

            .result-section {
                padding: 16px;
            }

        }

    </style>

</head>

<body>

<header>
    <div>
        <h1>Hostel Management System</h1>
        <p>Student Search Results</p>
    </div>
</header>


<div class="search-container">

    <a href="student-dashboard.php" class="back-link">
        &larr; Back to Dashboard
    </a>

    <h2 class="search-heading">Search Results</h2>

    <p class="search-description">
        Search keyword:
        <strong><?php echo e($search); ?></strong>
    </p>


    <?php if ($errorMessage !== ""): ?>

        <div class="error-message">
            <?php echo e($errorMessage); ?>
        </div>

    <?php elseif ($search === ""): ?>

        <div class="no-results">
            Please enter a keyword in the search box.
        </div>

    <?php elseif ($totalResults === 0): ?>

        <div class="no-results">
            <h3>No Results Found</h3>
            <p>Try searching with another keyword.</p>
        </div>

    <?php else: ?>

        <p class="search-count">
            Total matching results:
            <strong><?php echo $totalResults; ?></strong>
        </p>


        <!-- Application Results -->
        <?php if (!empty($applications)): ?>

            <div class="result-section">

                <h2>Application Records</h2>

                <?php foreach ($applications as $row): ?>

                    <div class="result-item">

                        <strong>Application ID:</strong>
                        <?php echo e($row["Application_ID"]); ?><br>

                        <strong>Date:</strong>
                        <?php echo e($row["Application_Date"]); ?><br>

                        <strong>Type:</strong>
                        <?php echo e($row["Application_Type"]); ?><br>

                        <strong>Status:</strong>
                        <?php echo e($row["Application_Status"]); ?><br>

                        <strong>Admin Remarks:</strong>
                        <?php echo e($row["Admin_Remarks"]); ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- Room Allocation Results -->
        <?php if (!empty($allocations)): ?>

            <div class="result-section">

                <h2>Room Allocation Information</h2>

                <?php foreach ($allocations as $row): ?>

                    <div class="result-item">

                        <strong>Room Number:</strong>
                        <?php echo e($row["Room_Number"]); ?><br>

                        <strong>Floor:</strong>
                        <?php echo e($row["Floor"]); ?><br>

                        <strong>Room Capacity:</strong>
                        <?php echo e($row["Room_Capacity"]); ?><br>

                        <strong>Available Seats:</strong>
                        <?php echo e($row["Available_Seats"]); ?><br>

                        <strong>Allocation Date:</strong>
                        <?php echo e($row["Allocation_Date"]); ?><br>

                        <strong>Status:</strong>
                        <?php echo e($row["Allocation_Status"]); ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- Available Rooms -->
        <?php if (!empty($availableRooms)): ?>

            <div class="result-section">

                <h2>Available Rooms</h2>

                <?php foreach ($availableRooms as $row): ?>

                    <div class="result-item">

                        <strong>Room Number:</strong>
                        <?php echo e($row["Room_Number"]); ?><br>

                        <strong>Floor:</strong>
                        <?php echo e($row["Floor"]); ?><br>

                        <strong>Room Capacity:</strong>
                        <?php echo e($row["Room_Capacity"]); ?><br>

                        <strong>Current Students:</strong>
                        <?php echo e($row["Current_Student"]); ?><br>

                        <strong>Available Seats:</strong>
                        <?php echo e($row["Available_Seats"]); ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- Payment Results -->
        <?php if (!empty($payments)): ?>

            <div class="result-section">

                <h2>Payment Records</h2>

                <?php foreach ($payments as $row): ?>

                    <div class="result-item">

                        <strong>Payment ID:</strong>
                        <?php echo e($row["Payment_ID"]); ?><br>

                        <strong>Payment Type:</strong>
                        <?php echo e($row["Payment_Type"]); ?><br>

                        <strong>Amount:</strong>
                        ৳<?php echo number_format((float)$row["Amount"], 2); ?><br>

                        <strong>Payment Date:</strong>
                        <?php echo e($row["Payment_Date"]); ?><br>

                        <strong>Payment Method:</strong>
                        <?php echo e($row["Payment_Method"]); ?><br>

                        <strong>Payment Status:</strong>
                        <?php echo e($row["Payment_Status"]); ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- Notice Results -->
        <?php if (!empty($notices)): ?>

            <div class="result-section">

                <h2>Notice Results</h2>

                <?php foreach ($notices as $row): ?>

                    <div class="result-item">

                        <strong>
                            <?php echo e($row["Notice_Title"]); ?>
                        </strong><br>

                        <?php echo nl2br(e($row["Notice_Content"])); ?><br>

                        <strong>Published Date:</strong>
                        <?php echo e($row["Publish_Date"]); ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html> 
