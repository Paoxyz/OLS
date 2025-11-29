<?php
include 'db_connect.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// ===== GET TEACHERS LIST =====
$teachers_query = "SELECT id, full_name FROM teachers ORDER BY full_name ASC";
$teachers_result = mysqli_query($conn, $teachers_query);

// ===== SET CURRENT TEACHER =====
$teacher_id = isset($_GET['teacher_id']) ? $_GET['teacher_id'] : null;
$current_teacher_name = "";

// Get current teacher's name for the header
if($teacher_id) {
    $t_name_query = mysqli_query($conn, "SELECT full_name FROM teachers WHERE id='$teacher_id'");
    if($row = mysqli_fetch_assoc($t_name_query)) {
        $current_teacher_name = $row['full_name'];
    }
}

// ===== SEND MESSAGE =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && !empty($_POST['message']) && !empty($_POST['teacher_id'])) {
    $tid = $_POST['teacher_id'];
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    // Insert with timestamp (default CURRENT_TIMESTAMP in DB)
    $insert = "INSERT INTO messages (sender_id, receiver_id, message, sender_type) 
               VALUES ('$student_id', '$tid', '$message', 'student')";
    
    if(mysqli_query($conn, $insert)) {
        // Redirect to prevent form resubmission
        header("Location: studentMessages.php?teacher_id=$tid");
        exit();
    }
}

// ===== FETCH CHAT MESSAGES =====
$chat_history = null;
if ($teacher_id) {
    $chat_history = mysqli_query($conn, "
        SELECT * FROM messages 
        WHERE (sender_id='$student_id' AND receiver_id='$teacher_id') 
           OR (sender_id='$teacher_id' AND receiver_id='$student_id') 
        ORDER BY timestamp ASC
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Messages | ZPPSU OLS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary: #800000;
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --sidebar-width: 260px;
        --sent-color: linear-gradient(135deg, #800000, #b22222);
        --received-color: rgba(255, 255, 255, 0.2);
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
        overflow: hidden; /* Prevent body scroll, use inner scroll */
    }

    /* LEFT: CONTACT LIST */
    .contacts-panel {
        width: 300px;
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        backdrop-filter: blur(10px);
    }
    
    .contacts-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
    .contacts-header h3 { color: #fff; font-size: 1.1em; }

    .contacts-list { flex: 1; overflow-y: auto; padding: 10px; }
    
    .contact-card {
        display: flex; align-items: center; gap: 15px;
        padding: 12px; margin-bottom: 8px;
        border-radius: 12px; cursor: pointer;
        text-decoration: none; color: #fff;
        transition: 0.2s;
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
        flex: 1;
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        backdrop-filter: blur(10px);
        position: relative;
    }

    /* Chat Header */
    .chat-header {
        padding: 15px 20px;
        background: rgba(0,0,0,0.2);
        border-bottom: 1px solid rgba(255,255,255,0.1);
        display: flex; align-items: center; gap: 15px;
    }
    .chat-header h3 { color: #fff; font-size: 1.1em; }
    .status-dot { width: 8px; height: 8px; background: #4CAF50; border-radius: 50%; }

    /* Chat Messages Body */
    .chat-body {
        flex: 1;
        padding: 20px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    /* Message Bubbles */
    .message { max-width: 70%; display: flex; flex-direction: column; }
    .sent { align-self: flex-end; align-items: flex-end; }
    .received { align-self: flex-start; align-items: flex-start; }

    .bubble {
        padding: 12px 16px;
        border-radius: 18px;
        font-size: 0.95em;
        line-height: 1.4;
        color: #fff;
        position: relative;
        word-wrap: break-word;
    }
    
    .sent .bubble {
        background: var(--sent-color);
        border-bottom-right-radius: 4px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }
    
    .received .bubble {
        background: var(--received-color);
        border-bottom-left-radius: 4px;
        border: 1px solid rgba(255,255,255,0.1);
    }

    .time { font-size: 0.7em; color: rgba(255,255,255,0.5); margin-top: 5px; }

    /* Input Area */
    .chat-input-area {
        padding: 15px 20px;
        background: rgba(0,0,0,0.2);
        border-top: 1px solid rgba(255,255,255,0.1);
    }
    
    .input-form { display: flex; gap: 10px; }
    
    .input-form textarea {
        flex: 1;
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.2);
        border-radius: 20px;
        padding: 12px 15px;
        color: #fff;
        outline: none;
        resize: none;
        height: 45px;
        font-family: 'Poppins', sans-serif;
    }
    
    .input-form textarea:focus { background: rgba(255,255,255,0.15); }
    
    .send-btn {
        width: 45px; height: 45px;
        border-radius: 50%;
        border: none;
        background: #fff;
        color: var(--primary);
        cursor: pointer;
        display: flex; align-items: center; justify-content: center;
        transition: 0.2s;
    }
    .send-btn:hover { transform: scale(1.1); }

    /* Empty State */
    .empty-state {
        height: 100%;
        display: flex; flex-direction: column;
        align-items: center; justify-content: center;
        color: #ccc;
        opacity: 0.7;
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
                <h3>Student Portal</h3>
                <span>ZPPSU OLS</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="studentDashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="studentLessons.php"><i class="fa-solid fa-book-open"></i> Lessons</a>
            <a href="studentCourses.php"><i class="fa-solid fa-graduation-cap"></i> My Courses</a>
            <a href="studentProgress.php"><i class="fa-solid fa-chart-line"></i> Progress</a>
            <a href="studentAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="studentMessages.php" class="active"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        
        <div class="contacts-panel">
            <div class="contacts-header">
                <h3><i class="fa-solid fa-users"></i> Teachers</h3>
            </div>
            <div class="contacts-list">
                <?php 
                if (mysqli_num_rows($teachers_result) > 0) {
                    while($t = mysqli_fetch_assoc($teachers_result)) {
                        $isActive = ($teacher_id == $t['id']) ? 'active' : '';
                        // Create initials
                        $initials = strtoupper(substr($t['full_name'], 0, 2));
                        
                        echo "
                        <a href='studentMessages.php?teacher_id={$t['id']}' class='contact-card $isActive'>
                            <div class='avatar'>$initials</div>
                            <div class='contact-info'>
                                <div style='font-weight:600; font-size:0.9em;'>".htmlspecialchars($t['full_name'])."</div>
                                <div style='font-size:0.75em; color:#ccc;'>Teacher</div>
                            </div>
                        </a>
                        ";
                    }
                }
                ?>
            </div>
        </div>

        <div class="chat-panel">
            <?php if ($teacher_id): ?>
                
                <div class="chat-header">
                    <div class="avatar" style="background:#fff; color:#800000; width:35px; height:35px; font-size:0.8em;">
                        <?php echo strtoupper(substr($current_teacher_name, 0, 2)); ?>
                    </div>
                    <div>
                        <h3><?php echo htmlspecialchars($current_teacher_name); ?></h3>
                        <div style="font-size:0.75em; color:#81c784; display:flex; align-items:center; gap:5px;">
                            <div class="status-dot"></div> Online
                        </div>
                    </div>
                </div>

                <div class="chat-body" id="chatBox">
                    <?php if (mysqli_num_rows($chat_history) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($chat_history)): ?>
                            <div class="message <?php echo ($row['sender_type'] === 'student') ? 'sent' : 'received'; ?>">
                                <div class="bubble">
                                    <?php echo htmlspecialchars($row['message']); ?>
                                </div>
                                <div class="time"><?php echo date('h:i A', strtotime($row['timestamp'])); ?></div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fa-regular fa-comments" style="font-size:3em; margin-bottom:15px;"></i>
                            <p>No messages yet. Say hello!</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="chat-input-area">
                    <form method="POST" class="input-form">
                        <input type="hidden" name="teacher_id" value="<?php echo htmlspecialchars($teacher_id); ?>">
                        <textarea name="message" placeholder="Type a message..." required></textarea>
                        <button type="submit" class="send-btn">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>

            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-paper-plane" style="font-size:4em; margin-bottom:20px; opacity:0.5;"></i>
                    <h2>Select a teacher</h2>
                    <p>Choose a teacher from the list to start chatting.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

<script>
    // Auto-scroll to bottom of chat
    const chatBox = document.getElementById('chatBox');
    if(chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }
</script>

</body>
</html>