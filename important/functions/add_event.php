<?php
session_start();
include '../components/db_connection.php';
include '../functions/login-checker.php';

$adminName = htmlspecialchars($_SESSION['first_name'] . " " . $_SESSION['last_name']);
$Idnumber = htmlspecialchars($_SESSION['id_number']);

// Only allow admins
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$errorMessage = '';

// --- BACKEND SECURITY CHECK ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $imageName = null;

    // --- NEW: BACKEND DATE VALIDATION ---
    $today = new DateTime('today'); // Get the start of today
    $start_obj = new DateTime($start_date);
    $end_obj = new DateTime($end_date);

    if ($start_obj < $today) {
        $errorMessage = "Error: The start date cannot be in the past.";
    } elseif ($end_obj < $start_obj) {
        $errorMessage = "Error: The end date cannot be before the start date.";
    } else {
        // Check for existing overlapping events, IGNORING archived ones
        $overlap_check_stmt = $conn->prepare(
            "SELECT COUNT(*) as count FROM events WHERE status != 'archived' AND ? < end_date AND ? > start_date"
        );
        $overlap_check_stmt->bind_param("ss", $start_date, $end_date);
        $overlap_check_stmt->execute();
        $result = $overlap_check_stmt->get_result();
        $row = $result->fetch_assoc();

        if ($row['count'] > 0) {
            $errorMessage = "Error: The selected date range overlaps with an existing event.";
        } else {
            // --- IMAGE UPLOAD & DATABASE INSERT LOGIC ---
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                // ... (image upload logic remains the same)
                $imageTmp = $_FILES['image']['tmp_name'];
                $originalName = $_FILES['image']['name'];
                $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

                if (in_array($ext, $allowedExt)) {
                    $imageName = uniqid('event_', true) . '.' . $ext;
                    $targetDir = realpath(__DIR__ . '/../uploads');
                    if ($targetDir === false) {
                        $targetDir = __DIR__ . '/../uploads';
                        mkdir($targetDir, 0777, true);
                    }
                    $targetPath = $targetDir . '/' . $imageName;

                    if (!move_uploaded_file($imageTmp, $targetPath)) {
                        $errorMessage = "Failed to move uploaded file.";
                    }
                } else {
                     $errorMessage = "Invalid image file type. Allowed: jpg, jpeg, png, gif, webp.";
                }
            }

            if (empty($errorMessage)) {
                $stmt = $conn->prepare("INSERT INTO events (title, description, image, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, 'active')");
                $stmt->bind_param("sssss", $title, $description, $imageName, $start_date, $end_date);

                if ($stmt->execute()) {
                    header("Location: ../admin/event_admin.php");
                    exit;
                } else {
                    $errorMessage = "Database error: " . $stmt->error;
                }
            }
        }
    }
}

// Fetch all non-archived event date ranges
$booked_dates_query = "SELECT start_date, end_date FROM events WHERE status != 'archived' ORDER BY start_date ASC";
$result = $conn->query($booked_dates_query);
$bookedRanges = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $bookedRanges[] = $row;
    }
}

// NEW: Get today's date for the HTML min attribute
$today_date_string = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../design/admin.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=notifications" />
    <title>Add New Event</title>
    
    <style>
        .error-message { 
            color: #d9534f; /* Softer red */
            font-weight: bold; 
            margin-top: 10px; 
            background-color: #f2dede; 
            border: 1px solid #ebccd1;
            padding: 10px;
            border-radius: 5px;
        }

        input[type="date"] {
            background-color: white;
            padding: 8px; /* More padding */
            border: 1px solid #ccc;
            border-radius: 4px;
            cursor: pointer;
            width: calc(100% - 18px); /* Adjust width to fit form */
        }

        /* --- NEW & IMPROVED DESIGN FOR UNAVAILABLE DATES --- */
        .unavailable-dates-container {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        
        .unavailable-dates-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 10px;
        }
        
        .unavailable-dates-header i {
            font-size: 1.5rem;
            color: #007bff; /* A nice primary blue */
        }

        .unavailable-dates-header h2 {
            margin: 0 0 0 12px;
            font-size: 1.1rem;
            font-weight: 600;
            color: #343a40;
        }
        
        .date-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-wrap: wrap; /* Allows dates to wrap to the next line */
            gap: 10px; /* Creates space between the date badges */
        }
        
        .date-item {
            background-color: #e9ecef;
            color: #495057;
            padding: 8px 15px;
            border-radius: 20px; /* Pill shape */
            font-size: 0.9rem;
            font-weight: 500;
            white-space: nowrap; /* Prevents the text from wrapping inside the badge */
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }

        .no-dates-message {
            color: #6c757d;
        }
    </style>
</head>
<body>
    <?php include '../components/sidebar-side.php'; ?>
    <main>
        <h1>Add New Event</h1>

        <div class="unavailable-dates-container">
            <div class="unavailable-dates-header">
                <i class="fas fa-calendar-times"></i>
                <h2>Booked Dates (Active Events)</h2>
            </div>
            
            <?php if (!empty($bookedRanges)): ?>
                <ul class="date-list">
                    <?php foreach ($bookedRanges as $range): ?>
                        <li class="date-item">
                            <?php 
                                $start = new DateTime($range['start_date']);
                                $end = new DateTime($range['end_date']);
                                echo htmlspecialchars($start->format('M d, Y')) . ' → ' . htmlspecialchars($end->format('M d, Y')); 
                            ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="no-dates-message">All dates are currently available.</p>
            <?php endif; ?>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <p class="error-message"><?php echo $errorMessage; ?></p>
        <?php endif; ?>

        <form class="add_event_sytle" method="post" enctype="multipart/form-data">
            <p>Title: <input type="text" name="title" required></p>
            <p>Description: <textarea name="description" required></textarea></p>
            <p>Image: <input type="file" name="image" required></p>
            
            <p>Start Date:
                <input type="date" id="start_date" name="start_date" required>
            </p>
            <p>End Date:
                <input type="date" id="end_date" name="end_date" required>
            </p>
            
            <button type="submit" id="submit-button">Add Event</button>
            <button type="button" onclick="window.location.href='../admin/event_admin.php'">Cancel</button>
        </form>
    </main>
    <?php include '../components/footer.php'; ?>
</body>
</html>