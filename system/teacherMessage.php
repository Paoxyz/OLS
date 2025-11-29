<?php
session_start();
include 'db_connect.php';

// 1. Security & Session Fix
if (!isset($_SESSION['teacher_name'])) {
    header("Location: teacherLogin.php");
    exit();
}

// 2. Fetch Teacher ID if not set (The Fix)
if (!isset($_SESSION['teacher_id'])) {
    $t_name = mysqli_real_escape_string($conn, $_SESSION['teacher_name']);
    $id_query = mysqli_query($conn, "SELECT id FROM teachers WHERE full_name='$t_name' LIMIT 1");
    
    if ($row = mysqli_fetch_assoc($id_query)) {
        $_SESSION['teacher_id'] = $row['id'];
    } else {
        // Fallback if teacher not found in DB
        $_SESSION['teacher_id'] = 1; 
    }
}

$teacher_id = $_SESSION['teacher_id'];

// 3. Get Student List for Sidebar
$students_query = mysqli_query($conn, "SELECT id, full_name FROM students ORDER BY full_name ASC");

// 4. Handle Selected Student
$student_id = isset($_GET['student_id']) ? $_GET['student_id'] : null;
$current_student_name = "";

if ($student_id) {
    // Get student name for header
    $s_name_query = mysqli_query($conn, "SELECT full_name FROM students WHERE id='$student_id'");
    if ($s_row = mysqli_fetch_assoc($s_name_query)) {
        $current_student_name = $s_row['full_name'];
    }

    // Handle Sending Message
    if ($_SERVER["REQUEST_METHOD"] === "POST" && !empty($_POST['message'])) {
        $message = mysqli_real_escape_string($conn, $_POST['message']);
        $insert = "INSERT INTO messages (sender_id, receiver_id, message, sender_type) 
                   VALUES ('$teacher_id', '$student_id', '$message', 'teacher')";
        if(mysqli_query($conn, $insert)){
            header("Location: teacherMessage.php?student_id=$student_id");
            exit();
        }
    }

    // Fetch Messages
    $query = "SELECT * FROM messages 
              WHERE (sender_id='$student_id' AND receiver_id='$teacher_id') 
                 OR (sender_id='$teacher_id' AND receiver_id='$student_id') 
              ORDER BY timestamp ASC";
    $chat_history = mysqli_query($conn, $query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Messages | Teacher Panel</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --sidebar-width: 260px;
        --sent-color: linear-gradient(135deg, #800000, #b22222); /* Teacher (Sender) Red */
        --received-color: rgba(255, 255, 255, 0.2); /* Student (Receiver) Gray */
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

    /* ===== MAIN CHAT LAYOUT ===== */
    .main-content {
        flex: 1; padding: 20px;
        display: flex; gap: 20px;
        overflow: hidden;
    }

    /* LEFT: CONTACT LIST */
    .contacts-panel {
        width: 300px;
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 20px; display: flex; flex-direction: column;
        overflow: hidden; backdrop-filter: blur(10px);
    }
    
    .contacts-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .contacts-header h3 { color: #fff; font-size: 1.1em; }

    .contacts-list { flex: 1; overflow-y: auto; padding: 10px; }
    
    .contact-card {
        display: flex; align-items: center; gap: 15px;
        padding: 12px; margin-bottom: 8px; border-radius: 12px; cursor: pointer;
        text-decoration: none; color: #fff; transition: 0.2s;
    }
    .contact-card:hover { background: rgba(255,255,255,0.05); }
    .contact-card.active { background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.2); }

    .avatar {
        width: 40px; height: 40px; background: #ddd; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        color: #333; font-weight: bold; font-size: 0.9em;
    }

    /* RIGHT: CHAT AREA */
    .chat-panel {
        flex: 1; background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 20px; display: flex; flex-direction: column;
        overflow: hidden; backdrop-filter: blur(10px);
    }

    .chat-header {
        padding: 15px 20px; background: rgba(0,0,0,0.2);
        border-bottom: 1px solid rgba(255,255,255,0.1);
        display: flex; align-items: center; gap: 15px;
    }
    .chat-header h3 { color: #fff; font-size: 1.1em; }

    .chat-body {
        flex: 1; padding: 20px; overflow-y: auto;
        display: flex; flex-direction: column; gap: 15px;
    }

    /* Bubbles */
    .message { max-width: 70%; display: flex; flex-direction: column; }
    .sent { align-self: flex-end; align-items: flex-end; } /* Teacher */
    .received { align-self: flex-start; align-items: flex-start; } /* Student */

    .bubble {
        padding: 12px 16px; border-radius: 18px; font-size: 0.95em;
        line-height: 1.4; color: #fff; word-wrap: break-word;
    }
    .sent .bubble { background: var(--sent-color); border-bottom-right-radius: 4px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
    .received .bubble { background: var(--received-color); border-bottom-left-radius: 4px; border: 1px solid rgba(255,255,255,0.1); }

    .time { font-size: 0.7em; color: rgba(255,255,255,0.5); margin-top: 5px; }

    /* Input */
    .chat-input-area {
        padding: 15px 20px; background: rgba(0,0,0,0.2); border-top: 1px solid rgba(255,255,255,0.1);
    }
    .input-form { display: flex; gap: 10px; }
    .input-form textarea {
        flex: 1; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2);
        border-radius: 20px; padding: 12px 15px; color: #fff; outline: none; resize: none;
        height: 45px; font-family: 'Poppins', sans-serif;
    }
    .input-form textarea:focus { background: rgba(255,255,255,0.15); }
    
    .send-btn {
        width: 45px; height: 45px; border-radius: 50%; border: none;
        background: #fff; color: var(--primary); cursor: pointer;
        display: flex; align-items: center; justify-content: center; transition: 0.2s;
    }
    .send-btn:hover { transform: scale(1.1); }

    .empty-state {
        height: 100%; display: flex; flex-direction: column;
        align-items: center; justify-content: center; color: #ccc; opacity: 0.7;
    }

    @media (max-width: 900px) {
        .contacts-panel { width: 80px; }
        .contact-info { display: none; }
        .contacts-header h3 { display: none; }
        .avatar { margin: 0 auto; }
    }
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
            <a href="teacherAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="teacherMessage.php" class="active"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        
        <div class="contacts-panel">
            <div class="contacts-header">
                <h3><i class="fa-solid fa-user-graduate"></i> Students</h3>
            </div>
            <div class="contacts-list">
                <?php 
                if (mysqli_num_rows($students_query) > 0) {
                    while($s = mysqli_fetch_assoc($students_query)) {
                        $isActive = ($student_id == $s['id']) ? 'active' : '';
                        $initials = strtoupper(substr($s['full_name'], 0, 2));
                        
                        echo "
                        <a href='teacherMessage.php?student_id={$s['id']}' class='contact-card $isActive'>
                            <div class='avatar'>$initials</div>
                            <div class='contact-info'>
                                <div style='font-weight:600; font-size:0.9em;'>".htmlspecialchars($s['full_name'])."</div>
                                <div style='font-size:0.75em; color:#ccc;'>Student</div>
                            </div>
                        </a>
                        ";
                    }
                }
                ?>
            </div>
        </div>

        <div class="chat-panel">
            <?php if ($student_id): ?>
                
                <div class="chat-header">
                    <div class="avatar" style="background:#fff; color:#800000; width:35px; height:35px; font-size:0.8em;">
                        <?php echo strtoupper(substr($current_student_name, 0, 2)); ?>
                    </div>
                    <div>
                        <h3><?php echo htmlspecialchars($current_student_name); ?></h3>
                        <div style="font-size:0.75em; color:#81c784;">Active</div>
                    </div>
                </div>

                <div class="chat-body" id="chatBox">
                    <?php if (mysqli_num_rows($chat_history) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($chat_history)): ?>
                            <div class="message <?php echo ($row['sender_type'] === 'teacher') ? 'sent' : 'received'; ?>">
                                <div class="bubble">
                                    <?php echo htmlspecialchars($row['message']); ?>
                                </div>
                                <div class="time"><?php echo date('h:i A', strtotime($row['timestamp'])); ?></div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fa-regular fa-comments" style="font-size:3em; margin-bottom:15px;"></i>
                            <p>No messages yet. Send a message to start.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="chat-input-area">
                    <form method="POST" class="input-form">
                        <textarea name="message" placeholder="Type a message..." required></textarea>
                        <button type="submit" class="send-btn">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>

            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-paper-plane" style="font-size:4em; margin-bottom:20px; opacity:0.5;"></i>
                    <h2>Select a Student</h2>
                    <p>Choose a student from the list to view conversations.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

<script>
    // Auto-scroll to bottom
    const chatBox = document.getElementById('chatBox');
    if(chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }
</script>

</body>
</html>