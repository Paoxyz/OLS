<?php
session_start();
include 'db_connect.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Fetch all available quizzes
$query = $conn->query("SELECT * FROM quizzes ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Available Quizzes</title>
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, rgba(128,0,0,0.95), rgba(178,34,34,0.9)),
                url('trade.jpg') no-repeat center center/cover;
    background-attachment: fixed;
    color: #fff;
    padding: 40px;
}
.container {
    max-width: 900px;
    margin: auto;
    background: rgba(255,255,255,0.1);
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 0 10px rgba(0,0,0,0.4);
    backdrop-filter: blur(8px);
}
h1 {
    text-align: center;
    margin-bottom: 25px;
}
.quiz-card {
    background: rgba(255,255,255,0.15);
    margin: 15px 0;
    padding: 20px;
    border-radius: 10px;
    transition: 0.3s;
}
.quiz-card:hover {
    background: rgba(255,255,255,0.25);
    transform: scale(1.02);
}
.quiz-card h3 {
    margin-bottom: 8px;
}
.quiz-card p {
    color: #ddd;
    margin: 5px 0 15px 0;
}
.take-btn {
    padding: 10px 16px;
    background: #fff;
    color: #800000;
    font-weight: 600;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.3s;
    text-decoration: none;
}
.take-btn:hover {
    background: #f5f5f5;
    transform: scale(1.05);
}
.logout-btn {
    display: inline-block;
    background: #fff;
    color: #800000;
    padding: 10px 15px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    float: right;
}
.logout-btn:hover {
    background: #f5f5f5;
}
.no-quiz {
    text-align: center;
    color: #eee;
    padding: 40px 0;
}
</style>
</head>
<body>
<div class="container">
    <a href="studentDashboard.php" class="logout-btn">🏠 Dashboard</a>
    <h1>📘 Available Quizzes</h1>
    <hr style="margin: 20px 0; border: 1px solid rgba(255,255,255,0.2);">

    <?php if ($query->num_rows > 0): ?>
        <?php while ($quiz = $query->fetch_assoc()): ?>
            <div class="quiz-card">
                <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                <p>Subject: <?php echo htmlspecialchars($quiz['subject']); ?></p>
                <p>Date Created: <?php echo date("F d, Y", strtotime($quiz['created_at'])); ?></p>
                <a href="studentTakeQuiz.php?quiz_id=<?php echo $quiz['id']; ?>" class="take-btn">Take Quiz</a>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="no-quiz">
            <h3>No quizzes available right now.</h3>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
