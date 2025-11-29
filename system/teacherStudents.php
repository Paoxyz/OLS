<?php
session_start();
include 'db_connect.php';

// Security Check
if (!isset($_SESSION['teacher_name'])) {
    header("Location: teacherLogin.php");
    exit();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: teacherStudents.php");
    exit();
}

// Handle Edit
if (isset($_POST['edit_student'])) {
    $id = intval($_POST['student_id']);
    $name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $course = mysqli_real_escape_string($conn, $_POST['course']);
    $section = mysqli_real_escape_string($conn, $_POST['section']); // Assuming you have a 'section' column

    // Use correct column names from your DB structure. 
    // If 'section' doesn't exist in DB, remove it from query.
    $stmt = $conn->prepare("UPDATE students SET full_name=?, course=?, year_level=? WHERE id=?");
    // Note: I mapped 'section' form input to 'year_level' DB column based on previous context, 
    // change 'year_level' to 'section' if you actually added that column.
    $stmt->bind_param("sssi", $name, $course, $section, $id);
    
    if($stmt->execute()) {
        $stmt->close();
        header("Location: teacherStudents.php?msg=updated");
        exit();
    } else {
        echo "Error updating: " . $conn->error;
    }
}

// Fetch Students
$result = $conn->query("SELECT * FROM students ORDER BY full_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Students | ZPPSU</title>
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

    /* ===== TABLE ===== */
    .table-container {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 16px; padding: 5px; backdrop-filter: blur(10px);
        overflow-x: auto; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    thead { background: rgba(0, 0, 0, 0.2); border-bottom: 1px solid rgba(255,255,255,0.1); }
    th { padding: 18px 20px; text-align: left; font-weight: 600; color: #e0e0e0; font-size: 0.9em; text-transform: uppercase; }
    td { padding: 15px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.95em; vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: rgba(255,255,255,0.05); }

    /* Avatar Initials */
    .avatar-sm {
        width: 35px; height: 35px; background: rgba(255,255,255,0.2); border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.8em; font-weight: 700; color: #fff; margin-right: 10px;
    }

    /* Actions */
    .btn-icon {
        width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;
        text-decoration: none; transition: 0.3s; margin-right: 5px; cursor: pointer; border: none; font-size: 0.9em;
    }
    .btn-edit { background: rgba(33, 150, 243, 0.2); color: #64b5f6; }
    .btn-edit:hover { background: #2196f3; color: #fff; }
    .btn-delete { background: rgba(244, 67, 54, 0.2); color: #e57373; }
    .btn-delete:hover { background: #f44336; color: #fff; }

    /* ===== MODAL ===== */
    .modal {
        display: none; position: fixed; z-index: 100; left: 0; top: 0; width: 100%; height: 100%;
        background-color: rgba(0,0,0,0.7); backdrop-filter: blur(5px);
        align-items: center; justify-content: center;
    }
    .modal-content {
        background: #1f1f1f; border: 1px solid #333;
        border-radius: 15px; width: 90%; max-width: 400px;
        padding: 25px; color: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        animation: zoomIn 0.3s ease;
    }
    @keyframes zoomIn { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }

    .modal-header h2 { font-size: 1.3em; margin-bottom: 20px; color: #fff; border-bottom: 1px solid #333; padding-bottom: 10px; }
    
    .input-group label { display: block; font-size: 0.85em; color: #ccc; margin-bottom: 5px; }
    .input-group input { 
        width: 100%; padding: 10px; margin-bottom: 15px; 
        background: #2b2b2b; border: 1px solid #444; color: #fff; border-radius: 8px;
    }

    .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px; }
    
    .btn-save { background: #fff; color: #800000; padding: 8px 20px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; }
    .btn-cancel { background: transparent; color: #ccc; padding: 8px 15px; border-radius: 8px; border: 1px solid #444; cursor: pointer; }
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
            <a href="teacherStudents.php" class="active"><i class="fa-solid fa-users"></i> Students</a>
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
            <div>
                <h1>Class List</h1>
                <p>Manage enrolled students.</p>
            </div>
            
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Find student...">
            </div>
        </div>

        <div class="table-container">
            <table id="studentsTable">
                <thead>
                    <tr>
                        <th>ID Number</th>
                        <th>Student Name</th>
                        <th>Course</th>
                        <th>Year/Section</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): 
                            $initials = strtoupper(substr($row['full_name'], 0, 2));
                            // Fallback if columns are null
                            $st_id = htmlspecialchars($row['student_id'] ?? '-');
                            $course = htmlspecialchars($row['course'] ?? 'N/A');
                            $year = htmlspecialchars($row['year_level'] ?? 'N/A'); // Mapped to Year Level
                        ?>
                        <tr>
                            <td style="font-family: monospace; color: #ccc;"><?= $st_id ?></td>
                            <td>
                                <div style="display:flex; align-items:center;">
                                    <span class="avatar-sm"><?= $initials ?></span>
                                    <?= htmlspecialchars($row['full_name']) ?>
                                </div>
                            </td>
                            <td><?= $course ?></td>
                            <td><?= $year ?></td>
                            <td>
                                <button class="btn-icon btn-edit" 
                                    onclick="openEditModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['full_name'])) ?>', '<?= htmlspecialchars(addslashes($course)) ?>', '<?= htmlspecialchars(addslashes($year)) ?>')">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <a href="teacherStudents.php?delete=<?= $row['id'] ?>" class="btn-icon btn-delete" onclick="return confirm('Are you sure you want to remove this student?')">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; padding:40px; color:#777;">No students enrolled yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Student Details</h2>
            </div>
            <form method="POST">
                <input type="hidden" name="student_id" id="edit_id">
                
                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" id="edit_name" required>
                </div>

                <div class="input-group">
                    <label>Course</label>
                    <input type="text" name="course" id="edit_course" required>
                </div>

                <div class="input-group">
                    <label>Year Level / Section</label>
                    <input type="text" name="section" id="edit_section" required>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" name="edit_student" class="btn-save">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

<script>
    // Modal Logic
    function openEditModal(id, name, course, section) {
        document.getElementById('editModal').style.display = 'flex';
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_course').value = course;
        document.getElementById('edit_section').value = section;
    }

    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }

    // Close modal if clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }

    // Search Logic
    function filterTable() {
        const input = document.getElementById("searchInput");
        const filter = input.value.toUpperCase();
        const table = document.getElementById("studentsTable");
        const tr = table.getElementsByTagName("tr");

        for (let i = 1; i < tr.length; i++) { // Start at 1 to skip header
            let tdName = tr[i].getElementsByTagName("td")[1]; // Name column
            let tdID = tr[i].getElementsByTagName("td")[0];   // ID column
            
            if (tdName || tdID) {
                let txtValueName = tdName.textContent || tdName.innerText;
                let txtValueID = tdID.textContent || tdID.innerText;
                
                if (txtValueName.toUpperCase().indexOf(filter) > -1 || txtValueID.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }       
        }
    }
</script>

</body>
</html>