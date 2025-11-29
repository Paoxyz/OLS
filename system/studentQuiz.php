<?php
session_start();
include 'db_connect.php';

// Security Check
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_name = $_SESSION['student_name'];

// Fetch all quizzes (sorted by newest first)
$query = "SELECT * FROM quizzes ORDER BY date_created DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quiz List | ZPPSU</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --sidebar-width: 260px;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }

    body {
        height: 100vh; width: 100%;
        background: #1a1a1a; overflow: hidden; display: flex;
    }

    /* Background Animation */
    body::before {
        content: ""; position: absolute; inset: 0;
        background: linear-gradient(135deg, rgba(128, 0, 0, 0.9), rgba(0, 0, 0, 0.9)), url('trade.jpg');
        background-size: cover; background-position: center;
        filter: blur(5px); z-index: -1;
        animation: scaleBg 20s infinite alternate;
    }
    @keyframes scaleBg { 0% { transform: scale(1); } 100% { transform: scale(1.1); } }

    /* ===== SIDEBAR ===== */
    .sidebar {
        width: var(--sidebar-width); height: 100vh;
        background: rgba(0, 0, 0, 0.4); border-right: 1px solid var(--glass-border);
        backdrop-filter: blur(15px); display: flex; flex-direction: column; padding: 20px; z-index: 10;
    }
    .brand { display: flex; align-items: center; gap: 15px; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .brand img { width: 50px; height: 50px; border-radius: 50%; border: 2px solid #fff; }
    .brand h3 { color: #fff; font-size: 1.1em; }
    .brand span { font-size: 0.7em; color: #ddd; }
    
    .nav-links { flex: 1; display: flex; flex-direction: column; gap: 10px; }
    .nav-links a { text-decoration: none; color: #e0e0e0; padding: 12px 15px; border-radius: 10px; display: flex; align-items: center; gap: 15px; transition: 0.3s; font-size: 0.95em; }
    .nav-links a:hover, .nav-links a.active { background: rgba(255, 255, 255, 0.15); color: #fff; border-left: 4px solid #fff; }
    .nav-links i { width: 20px; text-align: center; }
    
    .logout-btn { background: rgba(255, 50, 50, 0.2); color: #ffcccc; border: 1px solid rgba(255, 50, 50, 0.3); padding: 12px; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px; transition: 0.3s; text-decoration: none; font-weight: 600; margin-top: 20px; width: 100%; }
    .logout-btn:hover { background: rgba(255, 50, 50, 0.4); color: #fff; }

    /* ===== MAIN CONTENT ===== */
    .main-content {
        flex: 1; padding: 30px 40px; overflow-y: auto;
    }

    .header-area {
        display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;
    }
    .header-area h1 { font-size: 1.8em; color: #fff; font-weight: 600; }
    .header-area p { color: #ccc; font-size: 0.9em; }

    /* Search Bar */
    .search-box {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        padding: 8px 15px; border-radius: 20px; display: flex; align-items: center; gap: 10px; color: #fff;
    }
    .search-box input { background: transparent; border: none; outline: none; color: #fff; }
    .search-box input::placeholder { color: rgba(255,255,255,0.5); }

    /* ===== QUIZ GRID ===== */
    .quiz-grid {
        display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px;
    }

    .quiz-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 16px; padding: 25px; position: relative;
        backdrop-filter: blur(10px); transition: 0.3s;
        display: flex; flex-direction: column; justify-content: space-between;
    }
    .quiz-card:hover { transform: translateY(-5px); background: rgba(255,255,255,0.15); box-shadow: 0 10px 25px rgba(0,0,0,0.3); }

    .card-icon {
        width: 50px; height: 50px; border-radius: 12px; background: rgba(255, 193, 7, 0.2);
        color: #ffc107; display: flex; align-items: center; justify-content: center; font-size: 1.5em; margin-bottom: 15px;
    }

    .quiz-title { font-size: 1.2em; font-weight: 600; color: #fff; margin-bottom: 8px; }
    .quiz-desc { font-size: 0.85em; color: #ccc; margin-bottom: 20px; line-height: 1.5; flex-grow: 1; }

    .card-footer {
        padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.1);
        display: flex; justify-content: space-between; align-items: center;
    }
    
    .date-info { font-size: 0.8em; color: #aaa; }
    
    .btn-start {
        background: #fff; color: var(--primary); padding: 8px 20px;
        border-radius: 20px; text-decoration: none; font-size: 0.9em; font-weight: 700;
        transition: 0.3s; display: flex; align-items: center; gap: 5px;
    }
    .btn-start:hover { transform: scale(1.05); background: #f0f0f0; }

    /* New Badge */
    .badge-new {
        position: absolute; top: 15px; right: 15px;
        background: #ff4757; color: #fff; font-size: 0.65em; font-weight: 700;
        padding: 3px 8px; border-radius: 5px; text-transform: uppercase;
        animation: pulse 2s infinite;
    }
    @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.7; } 100% { opacity: 1; } }

    .empty-state { text-align: center; padding: 50px; color: #aaa; grid-column: 1/-1; }

</style>
</head>
<body>

    <div class="sidebar">
        <div class="brand">
            <img src="logo.jpg" alt="Logo">
            <div>
                <h3>Student Portal</h3>
                <span>ZPPSU OLS</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="studentDashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="studentLessons.php"><i class="fa-solid fa-book-open"></i> Lessons</a>
            <a href="studentCourses.php"><i class="fa-solid fa-graduation-cap"></i> My Courses</a>
            <a href="studentProgress.php"><i class="fa-solid fa-chart-line"></i> Progress</a>
            <a href="studentTasks.php"><i class="fa-solid fa-list-check"></i> Tasks</a>
            <a href="studentAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="studentQuiz.php" class="active"><i class="fa-solid fa-pen-to-square"></i> Take Quiz</a>
            <a href="studentMessages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h1>Available Quizzes</h1>
                <p>Select a quiz to start your assessment.</p>
            </div>
            
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" onkeyup="filterQuizzes()" placeholder="Find a quiz...">
            </div>
        </div>

        <div class="quiz-grid" id="quizContainer">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($quiz = $result->fetch_assoc()): 
                    // Calculate if NEW (posted within 3 days)
                    $postDate = strtotime($quiz['date_created']);
                    $isNew = (time() - $postDate) < (3 * 24 * 60 * 60);
                ?>
                    <div class="quiz-card">
                        <?php if($isNew): ?><span class="badge-new">New</span><?php endif; ?>
                        
                        <div class="card-icon"><i class="fa-solid fa-file-signature"></i></div>
                        
                        <div>
                            <div class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></div>
                            <div class="quiz-desc">
                                <?php echo htmlspecialchars($quiz['description'] ?? 'General knowledge assessment.'); ?>
                            </div>
                        </div>

                        <div class="card-footer">
                            <div class="date-info">
                                <i class="fa-regular fa-calendar"></i> <?php echo date("M d, Y", $postDate); ?>
                            </div>
                            <a href="studentTakeQuiz.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn-start">
                                Start <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-clipboard-check" style="font-size:3em; margin-bottom:15px; opacity:0.5;"></i>
                    <p>No active quizzes available at the moment.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

<script>
    function filterQuizzes() {
        const input = document.getElementById("searchInput");
        const filter = input.value.toUpperCase();
        const container = document.getElementById("quizContainer");
        const cards = container.getElementsByClassName("quiz-card");

        for (let i = 0; i < cards.length; i++) {
            let titleDiv = cards[i].getElementsByClassName("quiz-title")[0];
            if (titleDiv) {
                let txtValue = titleDiv.textContent || titleDiv.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    cards[i].style.display = "";
                } else {
                    cards[i].style.display = "none";
                }
            }
        }
    }
</script>

</body>
</html>