<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../components/db_connection.php';
// Optional: If you want to show a header for logged-in users
// include '../functions/login-checker.php'; 

// Check if an ID is provided in the URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: user.php'); // Redirect if no valid ID
    exit();
}

$news_id = $_GET['id'];

// Securely fetch the news article from the database
$stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
$stmt->bind_param("i", $news_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // No news found with that ID
    header('Location: user.php');
    exit();
}

$news = $result->fetch_assoc();

// Format the date for better readability
$formatted_date = date("F j, Y, g:i a", strtotime($news['created_at']));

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
    <link href="https://fonts.googleapis.com/css2?family=Inria+Serif:wght@700&family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
    <title><?= htmlspecialchars($news['title']) ?></title>
</head>
<body>

    <div class="news-container">
        <header class="news-header">
            <a href="user.php#news" class="back-link">&larr; Back to News</a>
        </header>

        <article class="news-article">
            <?php if (!empty($news['image'])): ?>
                <div class="news-image-container">
                    <img src="../uploads/<?= htmlspecialchars($news['image']) ?>" alt="<?= htmlspecialchars($news['title']) ?>" class="news-image">
                </div>
            <?php endif; ?>

            <div class="news-content">
                <p class="news-meta">Posted on <?= $formatted_date ?></p>
                <h1 class="news-title"><?= htmlspecialchars($news['title']) ?></h1>
                <div class="news-body">
                    <p><?= nl2br(htmlspecialchars($news['content'])) ?></p>
                </div>
            </div>
        </article>
    </div>

</body>
</html>