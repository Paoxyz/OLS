<?php
session_start();
include 'db_connect.php';

// Security Check
if (!isset($_SESSION['teacher_name'])) {
    header("Location: teacherLogin.php");
    exit();
}

$teacher_name = $_SESSION['teacher_name'];
$msg = "";

// --- Handle Add / Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $body = mysqli_real_escape_string($conn, $_POST['body']);

    if (isset($_POST['edit_id']) && !empty($_POST['edit_id'])) {
        $id = intval($_POST['edit_id']);
        if($conn->query("UPDATE announcements SET title='$title', body='$body' WHERE id=$id")) {
            $msg = "<div class='alert success'><i class='fa-solid fa-check'></i> Announcement updated.</div>";
            // Clear edit mode by redirecting to self without query params
            header("Refresh:1; url=teacherAnnouncements.php");
        }
    } else {
        if($conn->query("INSERT INTO announcements (teacher_name, title, body, date_posted) VALUES ('$teacher_name', '$title', '$body', NOW())")) {
            $msg = "<div class='alert success'><i class='fa-solid fa-check'></i> Announcement posted.</div>";
        }
    }
}

// --- Handle Delete ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM announcements WHERE id=$id");
    header("Location: teacherAnnouncements.php");
    exit();
}

// --- Handle Edit Fetch ---
$editData = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $editResult = $conn->query("SELECT * FROM announcements WHERE id=$id");
    $editData = $editResult->fetch_assoc();
}

// --- Fetch Announcements ---
$result = $conn->query("SELECT * FROM announcements ORDER BY date_posted DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Announcements | ZPPSU</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --sidebar-width: 260px;
        --gold: #FFD700;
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

    /* Alert */
    .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; color: #fff; background: rgba(46, 204, 113, 0.2); border: 1px solid rgba(46, 204, 113, 0.4); }

    /* ===== FORM CARD ===== */
    .post-creator-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 20px; padding: 25px; margin-bottom: 40px;
        backdrop-filter: blur(10px);
    }
    .form-header { margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 15px; }
    .form-header h3 { color: #fff; font-size: 1.2em; display: flex; gap: 10px; align-items: center; }

    .input-group { margin-bottom: 15px; }
    .input-group input, .input-group textarea {
        width: 100%; padding: 12px 15px; 
        background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.2);
        border-radius: 10px; color: #fff; outline: none; transition: 0.3s;
        font-family: 'Poppins', sans-serif;
    }
    .input-group input:focus, .input-group textarea:focus { border-color: #fff; background: rgba(0,0,0,0.3); }

    .btn-submit {
        background: #fff; color: var(--primary); border: none; padding: 10px 25px;
        border-radius: 10px; font-weight: 700; cursor: pointer; transition: 0.3s;
    }
    .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }

    .btn-cancel {
        background: transparent; border: 1px solid #ccc; color: #ccc; padding: 10px 20px;
        border-radius: 10px; text-decoration: none; font-size: 0.9em; margin-right: 10px;
    }
    .btn-cancel:hover { background: rgba(255,255,255,0.1); color: #fff; }

    /* ===== FEED LIST ===== */
    .feed-container { display: flex; flex-direction: column; gap: 20px; }

    .post-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 16px; padding: 25px; position: relative;
        backdrop-filter: blur(5px); border-left: 4px solid var(--gold);
        transition: 0.3s;
    }
    .post-card:hover { transform: translateY(-3px); background: rgba(255,255,255,0.15); }

    .post-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
    .post-title h3 { color: #fff; font-size: 1.2em; margin-bottom: 5px; }
    .post-meta { font-size: 0.8em; color: #bbb; display: flex; align-items: center; gap: 5px; }
    
    .post-body { color: #e0e0e0; font-size: 0.95em; line-height: 1.6; white-space: pre-wrap; }

    .post-actions { display: flex; gap: 10px; }
    .action-btn {
        width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center;
        text-decoration: none; transition: 0.3s; color: #fff;
    }
    .btn-edit { background: rgba(33, 150, 243, 0.2); color: #64b5f6; }
    .btn-edit:hover { background: #2196f3; color: #fff; }
    .btn-delete { background: rgba(244, 67, 54, 0.2); color: #e57373; }
    .btn-delete:hover { background: #f44336; color: #fff; }

</style>
</head>
<body>

    <div class="sidebar">
        <div class="brand">
            <img src="logo.jpg" alt="Logo">
            <div>
                <h3>Faculty Portal</h3>
                <span>ZPPSU OLS</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="teacherDashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="teacherLessons.php"><i class="fa-solid fa-book-open"></i> Lessons</a>
            <a href="teacherQuiz.php"><i class="fa-solid fa-pen-to-square"></i> Create Quiz</a>
            <a href="teacherScores.php"><i class="fa-solid fa-star"></i> Scores</a>
            <a href="teacherStudents.php"><i class="fa-solid fa-users"></i> Students</a>
            <a href="teacherReports.php"><i class="fa-solid fa-clipboard-list"></i> Reports</a>
            <a href="teacherAnnouncements.php" class="active"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="teacherMessage.php"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <h1>Classroom Updates</h1>
            <p>Post news and reminders for your students.</p>
        </div>

        <?php echo $msg; ?>

        <div class="post-creator-card">
            <div class="form-header">
                <h3>
                    <?php if($editData): ?>
                        <i class="fa-solid fa-pen-to-square"></i> Edit Announcement
                    <?php else: ?>
                        <i class="fa-solid fa-plus-circle"></i> Create New Post
                    <?php endif; ?>
                </h3>
            </div>
            <form method="POST">
                <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
                
                <div class="input-group">
                    <input type="text" name="title" placeholder="Title (e.g. Midterm Schedule)" 
                           value="<?= htmlspecialchars($editData['title'] ?? '') ?>" required>
                </div>

                <div class="input-group">
                    <textarea name="body" rows="4" placeholder="Type your message to the class here..." required><?= htmlspecialchars($editData['body'] ?? '') ?></textarea>
                </div>

                <div style="text-align: right;">
                    <?php if($editData): ?>
                        <a href="teacherAnnouncements.php" class="btn-cancel">Cancel</a>
                        <button type="submit" class="btn-submit">Update Post</button>
                    <?php else: ?>
                        <button type="submit" class="btn-submit">Post Announcement</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <h3 style="color:#fff; margin-bottom:20px; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:10px;">Recent Posts</h3>
        
        <div class="feed-container">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <div class="post-card">
                        <div class="post-header">
                            <div class="post-title">
                                <h3><?= htmlspecialchars($row['title']); ?></h3>
                                <div class="post-meta">
                                    <i class="fa-regular fa-clock"></i> 
                                    <?= date('M d, Y • h:i A', strtotime($row['date_posted'])); ?>
                                </div>
                            </div>
                            <div class="post-actions">
                                <a href="?edit=<?= $row['id']; ?>" class="action-btn btn-edit" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a href="?delete=<?= $row['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this post?')" title="Delete">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </div>
                        </div>
                        <div class="post-body">
                            <?= nl2br(htmlspecialchars($row['body'])); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align:center; padding:50px; color:#aaa;">
                    <i class="fa-solid fa-scroll" style="font-size:3em; margin-bottom:15px; opacity:0.5;"></i>
                    <p>No announcements posted yet.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>