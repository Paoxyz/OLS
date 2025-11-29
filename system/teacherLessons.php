<?php
session_start();
include 'db_connect.php';

// 1. Security Check
if (!isset($_SESSION['teacher_name'])) {
    header("Location: teacherLogin.php");
    exit();
}

$teacher_name = $_SESSION['teacher_name'];
// Default to 1 for demo purposes if not set
$teacher_id = isset($_SESSION['teacher_id']) ? $_SESSION['teacher_id'] : 1; 

$message_html = "";

// 2. Handle File Upload
if (isset($_POST['upload'])) {
    



    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $file_type = mysqli_real_escape_string($conn, $_POST['type']); 
    $description = ""; 

    $file_name = $_FILES['lesson_file']['name'];
    $file_tmp = $_FILES['lesson_file']['tmp_name'];
    $file_error = $_FILES['lesson_file']['error'];

    if (!file_exists('uploads')) {
        mkdir('uploads', 0777, true);
    }

    if ($file_error === 0) {
        $file_new_name = uniqid('', true) . "_" . $file_name;
        $file_destination = 'uploads/' . $file_new_name;

        if (move_uploaded_file($file_tmp, $file_destination)) {
            $sql = "INSERT INTO lessons (teacher_id, title, description, file_path, file_type) 
                    VALUES ('$teacher_id', '$title', '$description', '$file_new_name', '$file_type')";
            
            if (mysqli_query($conn, $sql)) {
                $message_html = "<div class='alert success'><i class='fa-solid fa-check-circle'></i> Upload Successful!</div>";
            } else {
                $message_html = "<div class='alert error'><i class='fa-solid fa-triangle-exclamation'></i> DB Error: " . mysqli_error($conn) . "</div>";
            }
        } else {
            $message_html = "<div class='alert error'><i class='fa-solid fa-xmark'></i> Failed to move file.</div>";
        }
    } else {
        $message_html = "<div class='alert error'><i class='fa-solid fa-xmark'></i> Upload Error Code: $file_error</div>";
    }
}

// 3. Handle Deletion
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $query = "SELECT file_path FROM lessons WHERE id=$id";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    if ($row) {
        $path = "uploads/" . $row['file_path'];
        if (file_exists($path)) {
            unlink($path);
        }
        mysqli_query($conn, "DELETE FROM lessons WHERE id=$id");
        header("Location: teacherLessons.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Lessons | ZPPSU</title>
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

    .header-area { margin-bottom: 30px; }
    .header-area h1 { font-size: 1.8em; color: #fff; font-weight: 600; }
    .header-area p { color: #ccc; font-size: 0.9em; }

    /* Alert Boxes */
    .alert {
        padding: 15px; border-radius: 10px; margin-bottom: 25px;
        color: #fff; font-size: 0.9em; display: flex; align-items: center; gap: 10px;
        animation: slideDown 0.5s ease-out;
    }
    .success { background: rgba(46, 204, 113, 0.2); border: 1px solid rgba(46, 204, 113, 0.4); }
    .error { background: rgba(231, 76, 60, 0.2); border: 1px solid rgba(231, 76, 60, 0.4); }
    @keyframes slideDown { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

    /* ===== UPLOAD CARD ===== */
    .upload-section {
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        border-radius: 20px;
        padding: 30px;
        backdrop-filter: blur(10px);
        margin-bottom: 40px;
    }

    .form-grid {
        display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 20px;
        align-items: end;
    }

    .input-group label { display: block; color: #ddd; font-size: 0.85em; margin-bottom: 8px; font-weight: 600; }
    .input-group input, .input-group select {
        width: 100%; padding: 12px 15px;
        background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2);
        border-radius: 10px; color: #fff; outline: none; transition: 0.3s;
    }
    .input-group input:focus, .input-group select:focus { background: rgba(255,255,255,0.2); border-color: #fff; }
    .input-group select option { background: #333; }

    /* Custom File Input */
    .file-upload-wrapper { position: relative; width: 100%; }
    .file-upload-wrapper input[type="file"] {
        position: absolute; left: 0; top: 0; opacity: 0; width: 100%; height: 100%; cursor: pointer;
    }
    .file-upload-btn {
        display: flex; align-items: center; justify-content: center; gap: 10px;
        padding: 12px; border: 1px dashed rgba(255,255,255,0.5); border-radius: 10px;
        color: #ddd; font-size: 0.9em; transition: 0.3s;
    }
    .file-upload-wrapper:hover .file-upload-btn { background: rgba(255,255,255,0.1); color: #fff; border-color: #fff; }

    .btn-submit {
        background: #fff; color: var(--primary); border: none; padding: 12px 25px;
        border-radius: 10px; font-weight: 600; cursor: pointer; transition: 0.3s; width: 100%;
    }
    .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }

    /* ===== TABLE ===== */
    .table-container {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 16px; padding: 5px; backdrop-filter: blur(10px);
        overflow-x: auto;
    }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    th { padding: 15px 20px; text-align: left; background: rgba(0,0,0,0.2); color: #e0e0e0; font-size: 0.9em; }
    td { padding: 15px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.95em; vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: rgba(255,255,255,0.05); }

    /* Badges & Icons */
    .badge { padding: 5px 10px; border-radius: 20px; font-size: 0.75em; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; }
    .badge-Lesson { background: rgba(33, 150, 243, 0.2); color: #64b5f6; }
    .badge-Activity { background: rgba(255, 152, 0, 0.2); color: #ffb74d; }

    .action-btn {
        width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
        text-decoration: none; transition: 0.3s; margin-right: 5px;
    }
    .btn-view { background: rgba(255,255,255,0.1); color: #fff; }
    .btn-view:hover { background: #fff; color: var(--primary); }
    .btn-delete { background: rgba(255, 71, 87, 0.2); color: #ff4757; }
    .btn-delete:hover { background: #ff4757; color: #fff; }

    @media (max-width: 900px) {
        .form-grid { grid-template-columns: 1fr; }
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
            <a href="teacherLessons.php" class="active"><i class="fa-solid fa-book-open"></i> Lessons</a>
            <a href="teacherQuiz.php"><i class="fa-solid fa-pen-to-square"></i> Create Quiz</a>
            <a href="teacherScores.php"><i class="fa-solid fa-star"></i> Scores</a>
            <a href="teacherStudents.php"><i class="fa-solid fa-users"></i> Students</a>
            <a href="teacherReports.php"><i class="fa-solid fa-clipboard-list"></i> Reports</a>
            <a href="teacherAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="teacherMessage.php"><i class="fa-solid fa-envelope"></i> Messages</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <h1>Content Management</h1>
            <p>Upload and manage learning materials.</p>
        </div>

        <?php echo $message_html; ?>

        <div class="upload-section">
            <h3 style="margin-bottom:20px; color:#fff;"><i class="fa-solid fa-cloud-arrow-up"></i> Upload Material</h3>
            <form action="teacherLessons.php" method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    
                    <div class="input-group">
                        <label>Title</label>
                        <input type="text" name="title" placeholder="e.g., Module 1: Introduction" required>
                    </div>

                    <div class="input-group">
                        <label>Category</label>
                        <select name="type">
                            <option value="Lesson">📖 Lesson (PDF/PPT)</option>
                            <option value="Activity">📝 Activity / Worksheet</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>File Attachment</label>
                        <div class="file-upload-wrapper">
                            <input type="file" name="lesson_file" id="real-file" required onchange="updateFileName()">
                            <div class="file-upload-btn">
                                <i class="fa-solid fa-paperclip"></i> <span id="file-name">Choose File...</span>
                            </div>
                        </div>
                    </div>

                </div>
                <div style="margin-top: 20px; text-align: right;">
                    <button type="submit" name="upload" class="btn-submit">
                        <i class="fa-solid fa-upload"></i> Upload to Class
                    </button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>File Information</th>
                        <th>Category</th>
                        <th>Date Uploaded</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT * FROM lessons ORDER BY id DESC";
                    $result = mysqli_query($conn, $sql);

                    if ($result && mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            // Badge Logic
                            $badgeClass = ($row['file_type'] == 'Lesson') ? 'badge-Lesson' : 'badge-Activity';
                            $icon = ($row['file_type'] == 'Lesson') ? 'fa-book' : 'fa-clipboard-list';

                            echo "<tr>";
                            echo "<td>
                                    <div style='display:flex; align-items:center; gap:10px;'>
                                        <div style='width:35px; height:35px; background:rgba(255,255,255,0.1); border-radius:8px; display:flex; align-items:center; justify-content:center;'>
                                            <i class='fa-solid $icon'></i>
                                        </div>
                                        <strong>" . htmlspecialchars($row['title']) . "</strong>
                                    </div>
                                  </td>";
                            
                            echo "<td><span class='badge $badgeClass'>" . htmlspecialchars($row['file_type']) . "</span></td>";
                            echo "<td style='color:#ccc;'>" . date('M d, Y', strtotime($row['upload_date'])) . "</td>";
                            
                            echo "<td>
                                    <a href='uploads/" . $row['file_path'] . "' target='_blank' class='action-btn btn-view' title='View'>
                                        <i class='fa-solid fa-eye'></i>
                                    </a>
                                    <a href='teacherLessons.php?delete=" . $row['id'] . "' class='action-btn btn-delete' title='Delete' onclick='return confirm(\"Are you sure you want to delete this?\")'>
                                        <i class='fa-solid fa-trash'></i>
                                    </a>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' style='text-align:center; padding:40px; color:#aaa;'>No materials uploaded yet.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

<script>
    function updateFileName() {
        const input = document.getElementById('real-file');
        const display = document.getElementById('file-name');
        if(input.files.length > 0) {
            display.textContent = input.files[0].name;
        } else {
            display.textContent = "Choose File...";
        }
    }
</script>

</body>
</html>