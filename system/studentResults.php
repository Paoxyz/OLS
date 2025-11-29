<?php
session_start();
include 'db_connect.php';

// Ensure student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Fetch quiz results for this student
$query = $conn->prepare("
    SELECT qr.*, q.title 
    FROM quiz_results qr
    JOIN quizzes q ON qr.quiz_id = q.id
    WHERE qr.student_id = ?
    ORDER BY qr.id DESC
");
$query->bind_param("s", $student_id);
$query->execute();
$results = $query->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Quiz Results</title>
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
    background: rgba(255,255,255,0.12);
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 0 10px rgba(0,0,0,0.4);
    backdrop-filter: blur(8px);
}
h1 {
    text-align: center;
    margin-bottom: 20px;
}
.table {
    width: 100%;
    border-collapse: collapse;
    color: #fff;
}
.table th, .table td {
    padding: 12px;
    border-bottom: 1px solid rgba(255,255,255,0.2);
    text-align: center;
}
.table th {
    background: rgba(255,255,255,0.15);
}
.table tr:hover {
    background: rgba(255,255,255,0.1);
}
.back-btn {
    display: block;
    margin-top: 25px;
    text-align: center;
    background: #fff;
    color: #800000;
    padding: 12px 20px;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    transition: 0.3s;
}
.back-btn:hover {
    transform: scale(1.05);
    background: #f5f5f5;
}
</style>
</head>
<body>
<div class="container">
    <h1>📊 My Quiz Results</h1>

    <?php if ($results->num_rows > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Quiz Title</th>
                    <th>Score (%)</th>
                    <th>Total Questions</th>
                    <th>Date Taken</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $results->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                        <td><?php echo round($row['score'], 2); ?>%</td>
                        <td><?php echo $row['total_questions']; ?></td>
                        <td><?php echo date("F d, Y h:i A", strtotime($row['timestamp'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="text-align:center;">No quiz results found yet.</p>
    <?php endif; ?>

    <a href="studentQuizzes.php" class="back-btn">← Back to Quizzes</a>
</div>
</body>
</html>
