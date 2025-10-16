<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../components/db_connection.php';
include '../functions/login-checker.php';

// Check if event_id is provided in the URL
if (!isset($_GET['event_id']) || empty($_GET['event_id'])) {
    header('Location: user.php');
    exit();
}

$event_id = $_GET['event_id'];
$current_user_id = $_SESSION['user_id'] ?? '0';

// MODIFIED: Fetch event title AND image from the database
$stmt = $conn->prepare("SELECT title, image FROM events WHERE event_id = ?");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = "Error: Event not found.";
    header('Location: user.php');
    exit();
}

$event = $result->fetch_assoc();
$event_title = $event['title'];
$event_image = $event['image']; // Store the image filename

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../design/user.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inria+Serif:wght@700&family=Inter:wght@400;700&display=swap" rel="stylesheet">
    <title>Join: <?= htmlspecialchars($event_title) ?></title>
</head>
<body class="join-event-page" style="background-image: url('../uploads/<?= htmlspecialchars($event_image) ?>');">

    <div class="form-container">
        <h2>Join Event: <?= htmlspecialchars($event_title) ?></h2>
        <p>Please provide your details below to volunteer for this event.</p>
        
        <form id="joinForm" action="../functions/handle_volunteer_join.php" method="POST">
            <input type="hidden" name="event_id" value="<?= htmlspecialchars($event_id); ?>">
            <input type="hidden" name="user_id" value="<?= htmlspecialchars($current_user_id); ?>">

            <div class="form-group">
                <label for="address">Street Address</label>
                <input type="text" id="address" name="address" required>
            </div>
            <div class="form-group">
                <label for="phone_number">Phone Number (Optional)</label>
                <input type="tel" id="phone_number" name="phone_number">
            </div>
            <div class="form-group">
                <label for="age">Age (Must be 18 or above)</label>
                <input type="number" id="age" name="age" required min="18">
            </div>
            <div class="form-group">
                <label for="sex">Sex</label>
                <select id="sex" name="sex">
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>
            <div class="form-group">
                <label for="reason">Reason for Joining (Optional)</label>
                <textarea id="reason" name="reason" rows="4"></textarea>
            </div>
            
            <div class="form-actions">
                <a href="user.php#events" class="form-btn form-btn-secondary">Cancel</a>
                <button type="submit" class="form-btn form-btn-primary">Submit and Join</button>
            </div>
        </form>
    </div>
</body>
</html>