<?php
session_start();
include 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$subject = isset($_GET['subject']) ? $_GET['subject'] : '';

// Fetch subject details for this student
$query = "SELECT subject, grade, teacher_id, date_recorded FROM grades WHERE student_id = ? AND subject = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $student_id, $subject);
$stmt->execute();
$result = $stmt->get_result();
$subjectData = $result->fetch_assoc();

// Optional: get teacher name if you have a teachers table
$teacher_name = "Unknown";
if (!empty($subjectData['teacher_id'])) {
    $teacher_query = "SELECT name FROM teachers WHERE id = ?";
    $stmt2 = $conn->prepare($teacher_query);
    $stmt2->bind_param("i", $subjectData['teacher_id']);
    $stmt2->execute();
    $teacher_result = $stmt2->get_result();
    if ($teacher_row = $teacher_result->fetch_assoc()) {
        $teacher_name = $teacher_row['name'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($subject); ?> | Subject View</title>
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}
body {
    height: 100vh;
    display: flex;
    background: linear-gradient(135deg, rgba(128,0,0,0.95), rgba(178,34,34,0.9)),
                url('trade.jpg') no-repeat center center/cover;
    background-attachment: fixed;
    color: #fff;
}
.sidebar {
    width: 270px;
    background: rgba(0, 0, 0, 0.55);
    backdrop-filter: blur(12px);
    border-right: 2px solid rgba(255,255,255,0.1);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 25px;
    box-shadow: 3px 0 10px rgba(0, 0, 0, 0.4);
    transition: 0.3s;
}
.sidebar:hover { width: 280px; }
.sidebar h2 {
    text-align: center;
    font-size: 1.4em;
    margin-bottom: 30px;
    color: #fff;
    text-shadow: 1px 1px 10px rgba(255,255,255,0.2);
}
.nav-links a {
    display: block;
    text-decoration: none;
    color: #fff;
    font-weight: 500;
    padding: 12px 14px;
    border-radius: 10px;
    margin: 8px 0;
    transition: 0.3s;
}
.nav-links a:hover {
    background: rgba(255,255,255,0.9);
    color: #800000;
    transform: translateX(6px);
}
.nav-links a.active {
    background: rgba(255,255,255,0.9);
    color: #800000;
}
.logout-btn {
    background: #fff;
    color: #800000;
    border: none;
    width: 100%;
    padding: 12px;
    border-radius: 10px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
    margin-top: 15px;
}
.logout-btn:hover {
    background: #f5f5f5;
    transform: translateY(-3px);
}
.main {
    flex: 1;
    padding: 50px;
    overflow-y: auto;
}
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.header h1 {
    font-size: 1.8em;
    text-shadow: 1px 1px 10px rgba(255,255,255,0.3);
}
.subject-card {
    margin-top: 40px;
    background: rgba(255,255,255,0.12);
    border-radius: 20px;
    padding: 30px;
    border: 2px solid rgba(255,255,255,0.2);
    box-shadow: 0 0 15px rgba(255,255,255,0.1);
    animation: fadeIn 0.7s ease-in-out;
    backdrop-filter: blur(10px);
}
.subject-card h2 {
    font-size: 1.5em;
    margin-bottom: 15px;
}
.subject-info {
    margin-top: 20px;
    font-size: 1.1em;
}
.subject-info p {
    margin: 10px 0;
}
.back-btn {
    display: inline-block;
    margin-top: 25px;
    text-decoration: none;
    background: #fff;
    color: #800000;
    padding: 10px 20px;
    border-radius: 10px;
    font-weight: bold;
    transition: 0.3s;
}
.back-btn:hover {
    background: #f1f1f1;
    transform: translateY(-3px);
}
@keyframes fadeIn {
    from {opacity: 0; transform: translateY(20px);}
    to {opacity: 1; transform: translateY(0);}
}
</style>
</head>
<body>
<div class="sidebar">
    <div>
        <h2>🎓 Student Panel</h2>
        <div class="nav-links">
            <a href="studentDashboard.php">🏠 Dashboard</a>
            <a href="studentCourses.php" class="active">📘 My Courses</a>
            <a href="studentProgress.php">⭐ Progress</a>
            <a href="studentAnnouncements.php">📰 Announcements</a>
            <a href="studentMessages.php">📤 Messages</a>
        </div>
    </div>
    <form action="logout.php" method="POST">
        <button type="submit" class="logout-btn">Logout</button>
    </form>
</div>

<div class="main">
    <div class="header">
        <h1>📖 <?php echo htmlspecialchars($subject); ?></h1>
        <p>Welcome, <?php echo htmlspecialchars($student_id); ?></p>
    </div>

    <div class="subject-card">
        <?php if ($subjectData): ?>
            <h2>Subject Details</h2>
            <div class="subject-info">
                <p><strong>Subject:</strong> <?php echo htmlspecialchars($subjectData['subject']); ?></p>
                <p><strong>Teacher:</strong> <?php echo htmlspecialchars($teacher_name); ?></p>
                <p><strong>Grade:</strong> <?php echo htmlspecialchars($subjectData['grade']); ?></p>
                <p><strong>Date Recorded:</strong> <?php echo htmlspecialchars($subjectData['date_recorded']); ?></p>
            </div>
        <?php else: ?>
            <p>No details found for this subject.</p>
        <?php endif; ?>

        <a href="studentCourses.php" class="back-btn">⬅ Back to Courses</a>
    </div>
</div>
</body>
</html>
