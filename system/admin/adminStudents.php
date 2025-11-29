<?php
session_start();
// Adjust path if necessary
include '../db_connect.php'; 

if (!isset($_SESSION['admin_id'])) {
    header("Location: adminLogin.php");
    exit;
}

$msg = "";

// --- DELETE STUDENT ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if(mysqli_query($conn, "DELETE FROM students WHERE id=$id")) {
        $msg = "<div class='alert success'><i class='fa-solid fa-check'></i> Student record deleted.</div>";
    }
}

// --- ADD STUDENT ---
if (isset($_POST['add'])) {
    $sid   = mysqli_real_escape_string($conn, $_POST['student_id']);
    $full  = mysqli_real_escape_string($conn, $_POST['full_name']);
    $pass  = $_POST['password']; 
    $course = mysqli_real_escape_string($conn, $_POST['course']);
    $year  = mysqli_real_escape_string($conn, $_POST['year_level']);

    $check = mysqli_query($conn, "SELECT id FROM students WHERE student_id='$sid'");
    if(mysqli_num_rows($check) > 0) {
        $msg = "<div class='alert error'><i class='fa-solid fa-circle-xmark'></i> Student ID already exists.</div>";
    } else {
        $sql = "INSERT INTO students (student_id, full_name, password, course, year_level)
                VALUES ('$sid', '$full', '$pass', '$course', '$year')";
        
        if(mysqli_query($conn, $sql)) {
            $msg = "<div class='alert success'><i class='fa-solid fa-user-plus'></i> Student enrolled successfully.</div>";
        } else {
            $msg = "<div class='alert error'><i class='fa-solid fa-triangle-exclamation'></i> DB Error: " . mysqli_error($conn) . "</div>";
        }
    }
}

// --- UPDATE STUDENT ---
if (isset($_POST['update_student'])) {
    $id = intval($_POST['edit_id']);
    $sid   = mysqli_real_escape_string($conn, $_POST['edit_student_id']);
    $full  = mysqli_real_escape_string($conn, $_POST['edit_full_name']);
    $course = mysqli_real_escape_string($conn, $_POST['edit_course']);
    $year  = mysqli_real_escape_string($conn, $_POST['edit_year_level']);

    // Update query
    $sql = "UPDATE students SET student_id='$sid', full_name='$full', course='$course', year_level='$year' WHERE id=$id";
    
    if(mysqli_query($conn, $sql)) {
        $msg = "<div class='alert success'><i class='fa-solid fa-pen-to-square'></i> Student details updated.</div>";
    } else {
        $msg = "<div class='alert error'><i class='fa-solid fa-triangle-exclamation'></i> Update failed: " . mysqli_error($conn) . "</div>";
    }
}

// FETCH STUDENTS
$q = mysqli_query($conn, "SELECT * FROM students ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Students | ZPPSU Admin</title>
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
        background: linear-gradient(135deg, rgba(128, 0, 0, 0.9), rgba(0, 0, 0, 0.9)), url('../trade.jpg');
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

    /* Alerts */
    .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; color: #fff; display: flex; gap: 10px; align-items: center; animation: fadeIn 0.5s ease; }
    .success { background: rgba(46, 204, 113, 0.2); border: 1px solid rgba(46, 204, 113, 0.4); }
    .error { background: rgba(231, 76, 60, 0.2); border: 1px solid rgba(231, 76, 60, 0.4); }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

    /* Form & Input */
    .glass-card { background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: 20px; padding: 25px; margin-bottom: 30px; backdrop-filter: blur(10px); }
    .card-header { border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 15px; margin-bottom: 20px; }
    .card-header h3 { color: #fff; font-size: 1.2em; display: flex; align-items: center; gap: 10px; }

    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
    .input-wrapper { position: relative; margin-bottom: 15px; }
    .input-wrapper i { position: absolute; left: 15px; top: 14px; color: #aaa; }
    
    input, select {
        width: 100%; padding: 12px 15px 12px 40px; 
        background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.2);
        border-radius: 10px; color: #fff; outline: none; transition: 0.3s;
    }
    input:focus { border-color: #fff; background: rgba(0,0,0,0.3); }
    select option { background: #333; }

    .btn-add { background: #fff; color: var(--primary); padding: 12px 25px; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; transition: 0.3s; width: 100%; margin-top: 10px; }
    .btn-add:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }

    /* Table */
    .table-responsive { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; color: #fff; font-size: 0.95em; }
    th { text-align: left; padding: 15px; background: rgba(255,255,255,0.1); font-weight: 600; color: #ddd; }
    td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: middle; }
    tr:last-child td { border-bottom: none; }
    tr:hover { background: rgba(255,255,255,0.05); }

    .avatar-icon { width: 35px; height: 35px; background: rgba(255,255,255,0.1); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-right: 10px; font-weight: bold; }
    
    .action-btn { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; margin-right: 5px; cursor: pointer; border: none; transition: 0.3s; text-decoration: none; color: #fff; }
    .btn-edit { background: rgba(33, 150, 243, 0.2); color: #64b5f6; }
    .btn-edit:hover { background: #2196f3; color: #fff; }
    .btn-delete { background: rgba(244, 67, 54, 0.2); color: #e74c3c; }
    .btn-delete:hover { background: #e74c3c; color: #fff; }

    .search-box { display: flex; align-items: center; background: rgba(255,255,255,0.1); padding: 0 15px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.2); width: 250px; }
    .search-box input { border: none; background: transparent; padding: 10px; padding-left: 5px; }
    .search-box i { position: static; color: #fff; }

    /* ===== MODAL ===== */
    .modal { display: none; position: fixed; z-index: 100; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); backdrop-filter: blur(5px); align-items: center; justify-content: center; }
    .modal-content { background: #1f1f1f; border: 1px solid #333; border-radius: 15px; width: 90%; max-width: 450px; padding: 25px; color: #fff; box-shadow: 0 10px 30px rgba(0,0,0,0.5); animation: zoomIn 0.3s ease; }
    @keyframes zoomIn { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }
    .modal-header h2 { font-size: 1.3em; margin-bottom: 20px; color: #fff; border-bottom: 1px solid #333; padding-bottom: 10px; }
    .input-group label { display: block; font-size: 0.85em; color: #ccc; margin-bottom: 5px; }
    .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px; }
    .btn-save { background: #fff; color: #800000; padding: 8px 20px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; }
    .btn-cancel { background: transparent; color: #ccc; padding: 8px 15px; border-radius: 8px; border: 1px solid #444; cursor: pointer; }

</style>
</head>
<body>

    <div class="sidebar">
        <div class="brand">
            <img src="../logo.jpg" alt="Logo">
            <div>
                <h3>Admin Panel</h3>
                <span>ZPPSU OLS</span>
            </div>
        </div>
        <div class="nav-links">
            <a href="adminDashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="adminTeachers.php"><i class="fa-solid fa-chalkboard-user"></i> Teachers</a>
            <a href="adminStudents.php" class="active"><i class="fa-solid fa-user-graduate"></i> Students</a>
            <a href="adminQuizzes.php"><i class="fa-solid fa-file-circle-question"></i> Quizzes</a>
            <a href="adminAnnouncements.php"><i class="fa-solid fa-bullhorn"></i> Announcements</a>
            <a href="adminLogs.php"><i class="fa-solid fa-clock-rotate-left"></i> System Logs</a>
        </div>
        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
        </form>
    </div>

    <div class="main-content">
        <div class="header-area">
            <div>
                <h1>Manage Students</h1>
                <p>Register and manage student records.</p>
            </div>
            
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search students...">
            </div>
        </div>

        <?php echo $msg; ?>

        <div class="glass-card">
            <div class="card-header">
                <h3><i class="fa-solid fa-user-plus"></i> Enroll New Student</h3>
            </div>
            <form method="POST">
                <div class="form-grid">
                    <div class="input-wrapper">
                        <i class="fa-solid fa-id-card"></i>
                        <input type="text" name="student_id" placeholder="Student ID (e.g. 2023-001)" required>
                    </div>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-user"></i>
                        <input type="text" name="full_name" placeholder="Full Name" required>
                    </div>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" placeholder="Password" required>
                    </div>
                    
                    <div class="input-wrapper">
                        <i class="fa-solid fa-graduation-cap"></i>
                        <select name="course" required>
                            <option value="" disabled selected>Select Course</option>
                            <option value="BSIT">BSIT</option>
                            <option value="BSCpE">BSCpE</option>
                            <option value="BEEd">BEEd</option>
                            <option value="BSEd">BSEd</option>
                            <option value="BSBA">BSBA</option>
                        </select>
                    </div>

                    <div class="input-wrapper">
                        <i class="fa-solid fa-layer-group"></i>
                        <select name="year_level" required>
                            <option value="" disabled selected>Year Level</option>
                            <option value="1st Year">1st Year</option>
                            <option value="2nd Year">2nd Year</option>
                            <option value="3rd Year">3rd Year</option>
                            <option value="4th Year">4th Year</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" name="add" class="btn-add">Register Student</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="glass-card">
            <div class="card-header">
                <h3><i class="fa-solid fa-users"></i> Enrolled Students</h3>
            </div>
            <div class="table-responsive">
                <table id="studentTable">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($q) > 0): ?>
                            <?php while ($s = mysqli_fetch_assoc($q)): 
                                $display_id = $s['student_id'] ?? 'N/A';
                                $display_course = $s['course'] ?? 'N/A';
                                $display_year = $s['year_level'] ?? 'N/A';
                            ?>
                            <tr>
                                <td style="font-family:monospace; color:#ccc;"><?= htmlspecialchars($display_id) ?></td>
                                <td>
                                    <div style="display:flex; align-items:center;">
                                        <div class="avatar-icon">
                                            <?= strtoupper(substr($s['full_name'], 0, 2)) ?>
                                        </div>
                                        <?= htmlspecialchars($s['full_name']) ?>
                                    </div>
                                </td>
                                <td><span style="background:rgba(255,255,255,0.1); padding:4px 8px; border-radius:5px; font-size:0.8em;"><?= htmlspecialchars($display_course) ?></span></td>
                                <td><?= htmlspecialchars($display_year) ?></td>
                                <td>
                                    <button class="action-btn btn-edit" onclick="openEditModal(
                                        '<?= $s['id'] ?>', 
                                        '<?= htmlspecialchars(addslashes($s['student_id'] ?? '')) ?>', 
                                        '<?= htmlspecialchars(addslashes($s['full_name'])) ?>', 
                                        '<?= htmlspecialchars(addslashes($s['course'] ?? '')) ?>', 
                                        '<?= htmlspecialchars(addslashes($s['year_level'] ?? '')) ?>'
                                    )">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>

                                    <a href="?delete=<?= $s['id'] ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this student record?');">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:40px; color:#aaa;">No students enrolled yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit Student Details</h2>
            </div>
            <form method="POST">
                <input type="hidden" name="edit_id" id="edit_id">
                
                <div class="input-wrapper">
                    <label>Student ID</label>
                    <input type="text" name="edit_student_id" id="edit_student_id" required>
                </div>

                <div class="input-wrapper">
                    <label>Full Name</label>
                    <input type="text" name="edit_full_name" id="edit_full_name" required>
                </div>

                <div class="input-wrapper">
                    <label>Course</label>
                    <select name="edit_course" id="edit_course" required>
                        <option value="BSIT">BSIT</option>
                        <option value="BSCpE">BSCpE</option>
                        <option value="BEEd">BEEd</option>
                        <option value="BSEd">BSEd</option>
                        <option value="BSBA">BSBA</option>
                    </select>
                </div>

                <div class="input-wrapper">
                    <label>Year Level</label>
                    <select name="edit_year_level" id="edit_year_level" required>
                        <option value="1st Year">1st Year</option>
                        <option value="2nd Year">2nd Year</option>
                        <option value="3rd Year">3rd Year</option>
                        <option value="4th Year">4th Year</option>
                    </select>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" name="update_student" class="btn-save">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

<script>
    function filterTable() {
        const input = document.getElementById("searchInput");
        const filter = input.value.toUpperCase();
        const table = document.getElementById("studentTable");
        const tr = table.getElementsByTagName("tr");

        for (let i = 1; i < tr.length; i++) {
            let tdID = tr[i].getElementsByTagName("td")[0];
            let tdName = tr[i].getElementsByTagName("td")[1];
            
            if (tdID || tdName) {
                let txtValueID = tdID.textContent || tdID.innerText;
                let txtValueName = tdName.textContent || tdName.innerText;
                
                if (txtValueID.toUpperCase().indexOf(filter) > -1 || txtValueName.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }       
        }
    }

    // Modal Logic
    function openEditModal(id, sid, name, course, year) {
        document.getElementById('editModal').style.display = 'flex';
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_student_id').value = sid;
        document.getElementById('edit_full_name').value = name;
        document.getElementById('edit_course').value = course;
        document.getElementById('edit_year_level').value = year;
    }

    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

</body>
</html>