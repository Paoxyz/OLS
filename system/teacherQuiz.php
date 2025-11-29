<?php
session_start();
include 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['teacher_name'])) {
    header("Location: teacherLogin.php");
    exit();
}

$teacher_name = $_SESSION['teacher_name'];

// Handle quiz creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    // Default to 1 if session ID isn't set (for demo)
    $teacher_id = $_SESSION['teacher_id'] ?? 1; 

    // 1. Insert Quiz
    $insert_quiz = "INSERT INTO quizzes (teacher_id, title, description) VALUES ('$teacher_id', '$title', '$description')";
    
    if ($conn->query($insert_quiz)) {
        $quiz_id = $conn->insert_id;

        // 2. Insert Questions
        if(isset($_POST['questions']) && is_array($_POST['questions'])) {
            foreach ($_POST['questions'] as $q) {
                $question = mysqli_real_escape_string($conn, $q['question']);
                $a = mysqli_real_escape_string($conn, $q['a']);
                $b = mysqli_real_escape_string($conn, $q['b']);
                $c = mysqli_real_escape_string($conn, $q['c']);
                $d = mysqli_real_escape_string($conn, $q['d']);
                $correct = mysqli_real_escape_string($conn, $q['correct']);

                $sql_q = "INSERT INTO quiz_questions (quiz_id, question, option_a, option_b, option_c, option_d, correct_option)
                          VALUES ('$quiz_id', '$question', '$a', '$b', '$c', '$d', '$correct')";
                $conn->query($sql_q);
            }
        }

        echo "<script>
                alert('Quiz created successfully!'); 
                window.location.href='teacherQuiz.php';
              </script>";
        exit();
    } else {
        echo "<script>alert('Error creating quiz: " . $conn->error . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Quiz | ZPPSU</title>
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

    /* ===== QUIZ FORM ===== */
    .quiz-form-container {
        max-width: 900px;
        margin: 0 auto;
    }

    /* Section 1: Details */
    .details-card {
        background: var(--glass-bg); border: 1px solid var(--glass-border);
        border-radius: 20px; padding: 30px; backdrop-filter: blur(10px);
        margin-bottom: 30px;
    }

    .input-group { margin-bottom: 20px; }
    .input-group label { display: block; color: #ddd; font-weight: 600; margin-bottom: 8px; font-size: 0.9em; }
    .input-group input, .input-group textarea, .input-group select {
        width: 100%; padding: 12px 15px; background: rgba(0,0,0,0.2);
        border: 1px solid rgba(255,255,255,0.2); border-radius: 10px;
        color: #fff; outline: none; transition: 0.3s;
    }
    .input-group input:focus { border-color: #fff; background: rgba(0,0,0,0.3); }

    /* Section 2: Questions */
    .question-list { display: flex; flex-direction: column; gap: 20px; }

    .question-card {
        background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.1);
        border-radius: 15px; padding: 25px; position: relative;
        animation: fadeIn 0.5s ease;
    }

    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    .q-header {
        display: flex; justify-content: space-between; align-items: center;
        margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px;
    }
    .q-number { font-weight: 700; color: #FFD700; font-size: 1.1em; }
    
    .btn-remove {
        background: rgba(255, 50, 50, 0.2); color: #ffcccc; border: none;
        padding: 5px 12px; border-radius: 8px; cursor: pointer; font-size: 0.8em;
    }
    .btn-remove:hover { background: #ff4757; color: #fff; }

    /* Grid for Options */
    .options-grid {
        display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;
    }

    /* Actions */
    .actions-bar {
        display: flex; justify-content: space-between; align-items: center;
        margin-top: 30px; padding-bottom: 50px;
    }

    .btn-add {
        background: transparent; border: 2px dashed rgba(255,255,255,0.3);
        color: #fff; padding: 15px 30px; border-radius: 15px;
        cursor: pointer; font-weight: 600; transition: 0.3s; width: 48%;
    }
    .btn-add:hover { background: rgba(255,255,255,0.1); border-color: #fff; }

    .btn-save {
        background: #fff; color: var(--primary); border: none;
        padding: 15px 30px; border-radius: 15px; cursor: pointer;
        font-weight: 700; transition: 0.3s; width: 48%; box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }
    .btn-save:hover { transform: translateY(-3px); }

    /* Select option styling */
    option { background: #333; color: #fff; }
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
            <a href="teacherQuiz.php" class="active"><i class="fa-solid fa-pen-to-square"></i> Create Quiz</a>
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
            <h1>Quiz Creator</h1>
            <p>Design a new assessment for your students.</p>
        </div>

        <div class="quiz-form-container">
            <form method="POST">
                
                <div class="details-card">
                    <h3 style="margin-bottom:20px; color:#fff; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:10px;">
                        <i class="fa-solid fa-circle-info"></i> Quiz Details
                    </h3>
                    <div class="input-group">
                        <label>Quiz Title</label>
                        <input type="text" name="title" placeholder="e.g. Midterm Examination: IT 101" required>
                    </div>
                    <div class="input-group">
                        <label>Description / Instructions</label>
                        <textarea name="description" rows="3" placeholder="Enter instructions for the students..." required></textarea>
                    </div>
                </div>

                <div id="questions-container" class="question-list">
                    <div class="question-card" id="q-box-0">
                        <div class="q-header">
                            <span class="q-number">Question 1</span>
                            </div>
                        
                        <div class="input-group">
                            <input type="text" name="questions[0][question]" placeholder="Type your question here..." required>
                        </div>

                        <div class="options-grid">
                            <div class="input-group">
                                <label>Option A</label>
                                <input type="text" name="questions[0][a]" required>
                            </div>
                            <div class="input-group">
                                <label>Option B</label>
                                <input type="text" name="questions[0][b]" required>
                            </div>
                            <div class="input-group">
                                <label>Option C</label>
                                <input type="text" name="questions[0][c]" required>
                            </div>
                            <div class="input-group">
                                <label>Option D</label>
                                <input type="text" name="questions[0][d]" required>
                            </div>
                        </div>

                        <div class="input-group">
                            <label style="color:#FFD700;">Correct Answer</label>
                            <select name="questions[0][correct]" required>
                                <option value="" disabled selected>Select Answer</option>
                                <option value="A">Option A</option>
                                <option value="B">Option B</option>
                                <option value="C">Option C</option>
                                <option value="D">Option D</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="actions-bar">
                    <button type="button" class="btn-add" onclick="addQuestion()">
                        <i class="fa-solid fa-plus-circle"></i> Add Question
                    </button>
                    <button type="submit" class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i> Publish Quiz
                    </button>
                </div>

            </form>
        </div>
    </div>

<script>
    let questionCount = 1;

    function addQuestion() {
        const container = document.getElementById('questions-container');
        const index = questionCount; 

        const div = document.createElement('div');
        div.classList.add('question-card');
        div.id = `q-box-${index}`;
        
        div.innerHTML = `
            <div class="q-header">
                <span class="q-number">Question ${index + 1}</span>
                <button type="button" class="btn-remove" onclick="removeQuestion(${index})">
                    <i class="fa-solid fa-trash"></i> Remove
                </button>
            </div>
            
            <div class="input-group">
                <input type="text" name="questions[${index}][question]" placeholder="Type your question here..." required>
            </div>

            <div class="options-grid">
                <div class="input-group">
                    <label>Option A</label>
                    <input type="text" name="questions[${index}][a]" required>
                </div>
                <div class="input-group">
                    <label>Option B</label>
                    <input type="text" name="questions[${index}][b]" required>
                </div>
                <div class="input-group">
                    <label>Option C</label>
                    <input type="text" name="questions[${index}][c]" required>
                </div>
                <div class="input-group">
                    <label>Option D</label>
                    <input type="text" name="questions[${index}][d]" required>
                </div>
            </div>

            <div class="input-group">
                <label style="color:#FFD700;">Correct Answer</label>
                <select name="questions[${index}][correct]" required>
                    <option value="" disabled selected>Select Answer</option>
                    <option value="A">Option A</option>
                    <option value="B">Option B</option>
                    <option value="C">Option C</option>
                    <option value="D">Option D</option>
                </select>
            </div>
        `;

        container.appendChild(div);
        
        // Scroll to the new question smoothly
        div.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        questionCount++;
    }

    function removeQuestion(id) {
        const element = document.getElementById(`q-box-${id}`);
        if(element) {
            // Optional: Animate out
            element.style.opacity = '0';
            element.style.transform = 'translateY(10px)';
            setTimeout(() => {
                element.remove();
            }, 300);
        }
    }
</script>

</body>
</html>