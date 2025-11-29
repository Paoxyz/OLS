<?php
session_start();
include 'db_connect.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$session_student_id = $_SESSION['student_id'];

// ======================================================
// 🔴 FIX: GET THE REAL DATABASE ID (PRIMARY KEY)
// ======================================================
$get_real_id = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
$get_real_id->bind_param("s", $session_student_id);
$get_real_id->execute();
$id_result = $get_real_id->get_result();

if ($row = $id_result->fetch_assoc()) {
    $real_student_db_id = $row['id']; // This is the integer ID (e.g., 1, 5, 42)
} else {
    // Fallback: If not found by string, maybe the session ALREADY has the int ID?
    // Use the session ID directly if the lookup failed.
    $real_student_db_id = $session_student_id; 
}
// ======================================================

// Validate quiz_id
if (!isset($_GET['quiz_id'])) {
    die("Quiz not found.");
}

$quiz_id = intval($_GET['quiz_id']);

// Fetch quiz details
$quiz_query = $conn->prepare("SELECT * FROM quizzes WHERE id = ?");
$quiz_query->bind_param("i", $quiz_id);
$quiz_query->execute();
$quiz = $quiz_query->get_result()->fetch_assoc();

if (!$quiz) {
    die("Quiz not found.");
}

$score_message = "";
if (isset($_GET['retry'])) {
    $score_message = ""; 
}

// === HANDLE SUBMISSION ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $score = 0;
    $total = 0;

    $ans_query = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
    $ans_query->bind_param("i", $quiz_id);
    $ans_query->execute();
    $answers_result = $ans_query->get_result();

    while ($ans = $answers_result->fetch_assoc()) {
        $total++;
        // Safety Check for Question ID
        $qid = isset($ans['id']) ? $ans['id'] : $ans['question_id'];
        
        // Safety Check for Correct Option
        $correct = "";
        if(isset($ans['correct_option'])) $correct = strtoupper(trim($ans['correct_option']));
        elseif(isset($ans['correct_answer'])) $correct = strtoupper(trim($ans['correct_answer']));
        
        $user_answer = isset($_POST["q$qid"]) ? strtoupper(trim($_POST["q$qid"])) : '';

        if ($user_answer === $correct) {
            $score++;
        }
    }

    $percentage = ($total > 0) ? ($score / $total) * 100 : 0;
    
    $status_text = ($percentage >= 50) ? "PASSED" : "FAILED";
    $status_color = ($percentage >= 50) ? "#4caf50" : "#ff5252";
    $badge_icon = ($percentage >= 50) ? "fa-circle-check" : "fa-circle-xmark";

    // 🔴 UPDATED INSERT QUERY using $real_student_db_id
    // Also ensuring types are correct: "iidd" -> int (id), int (quiz), double (score), double (total)
    $save = $conn->prepare("INSERT INTO scores (student_id, quiz_id, score, total_score, date_taken) VALUES (?, ?, ?, ?, NOW())");
    $save->bind_param("iidd", $real_student_db_id, $quiz_id, $score, $total);
    
    if ($save->execute()) {
        // Success Message Generation
        $score_message = "
        <div class='result-overlay'>
            <div class='score-card'>
                <div class='icon-wrapper' style='color:$status_color'><i class='fa-solid $badge_icon'></i></div>
                <h2>Quiz Completed!</h2>
                <p class='status-text' style='color:$status_color'>You <strong>$status_text</strong> this assessment.</p>
                <div class='score-circle' style='border-color:$status_color'>
                    <span style='color:$status_color'>$score</span><small>/ $total</small>
                </div>
                <p class='percentage'>" . round($percentage, 0) . "% Score</p>
                <div class='action-buttons'>
                    <button onclick='window.location.href=\"studentTakeQuiz.php?quiz_id=$quiz_id&retry=1\"' class='btn-retry'><i class='fa-solid fa-rotate-right'></i> Retake Quiz</button>
                    <button onclick='window.location.href=\"studentQuiz.php\"' class='btn-back'><i class='fa-solid fa-arrow-left'></i> Back to List</button>
                </div>
            </div>
        </div>";
    } else {
        // Fallback error message if constraints still fail
        $score_message = "<div style='color:red; text-align:center; padding:20px;'>Error saving score: " . $conn->error . "</div>";
    }
}

// === FETCH QUESTIONS FOR DISPLAY ===
$questions_query = $conn->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
$questions_query->bind_param("i", $quiz_id);
$questions_query->execute();
$questions_result = $questions_query->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($quiz['title']); ?> | ZPPSU</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* ... (KEEP YOUR EXISTING CSS HERE) ... */
    :root { --primary: #800000; --glass-bg: rgba(255, 255, 255, 0.1); --glass-border: rgba(255, 255, 255, 0.2); }
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
    body { min-height: 100vh; background: #1a1a1a; color: #fff; padding: 40px 20px; display: flex; justify-content: center; }
    body::before { content: ""; position: fixed; inset: 0; background: linear-gradient(135deg, rgba(128, 0, 0, 0.9), rgba(0, 0, 0, 0.9)), url('trade.jpg'); background-size: cover; background-position: center; filter: blur(5px); z-index: -1; }
    .container { width: 100%; max-width: 800px; position: relative; z-index: 1; }
    .quiz-header { background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: 15px; padding: 30px; text-align: center; backdrop-filter: blur(10px); margin-bottom: 30px; }
    .quiz-header h1 { font-size: 1.8em; margin-bottom: 5px; color: #fff; }
    .quiz-header p { color: #ccc; font-size: 0.9em; }
    .question-card { background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.1); border-radius: 15px; padding: 25px; margin-bottom: 25px; }
    .q-title { font-size: 1.1em; font-weight: 600; margin-bottom: 15px; color: #e0e0e0; }
    .options-group { display: flex; flex-direction: column; gap: 10px; }
    .option-label { display: flex; align-items: center; gap: 12px; padding: 12px 15px; border-radius: 10px; background: rgba(255,255,255,0.05); border: 1px solid transparent; cursor: pointer; transition: 0.2s; }
    .option-label:hover { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); }
    input[type="radio"] { accent-color: var(--primary); transform: scale(1.2); }
    .form-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 30px; padding-bottom: 50px; }
    .btn-submit { background: #fff; color: var(--primary); border: none; padding: 12px 30px; border-radius: 10px; font-weight: 700; cursor: pointer; transition: 0.3s; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
    .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.4); }
    .btn-cancel { color: #ccc; text-decoration: none; font-size: 0.9em; padding: 10px 20px; }
    .btn-cancel:hover { background: rgba(255,255,255,0.1); color: #fff; border-radius: 8px; }
    .result-overlay { position: fixed; inset: 0; z-index: 100; background: rgba(0,0,0,0.8); backdrop-filter: blur(8px); display: flex; align-items: center; justify-content: center; animation: fadeIn 0.5s ease; }
    .score-card { background: #1f1f1f; border: 1px solid #333; width: 90%; max-width: 400px; padding: 40px; border-radius: 20px; text-align: center; box-shadow: 0 10px 40px rgba(0,0,0,0.5); animation: zoomIn 0.4s ease; }
    .icon-wrapper { font-size: 3em; margin-bottom: 15px; }
    .status-text { color: #aaa; margin-bottom: 25px; }
    .score-circle { width: 100px; height: 100px; border-radius: 50%; border: 4px solid #fff; margin: 0 auto 15px; display: flex; flex-direction: column; align-items: center; justify-content: center; font-weight: 700; font-size: 2em; }
    .score-circle small { font-size: 0.4em; color: #888; font-weight: 400; }
    .percentage { font-size: 1.2em; color: #fff; margin-bottom: 30px; font-weight: 600; }
    .action-buttons { display: flex; flex-direction: column; gap: 10px; }
    .btn-retry { background: var(--primary); color: #fff; border: none; padding: 12px; border-radius: 8px; font-weight: 600; cursor: pointer; }
    .btn-back { background: transparent; border: 1px solid #444; color: #ccc; padding: 12px; border-radius: 8px; cursor: pointer; }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes zoomIn { from { transform: scale(0.8); opacity: 0; } to { transform: scale(1); opacity: 1; } }
</style>
</head>
<body>

<div class="container">
    <?php if (!empty($score_message)): ?>
        <?php echo $score_message; ?>
    <?php else: ?>
        <div class="quiz-header">
            <h1><?php echo htmlspecialchars($quiz['title']); ?></h1>
            <p><i class="fa-solid fa-book"></i> Info: <?php echo htmlspecialchars($quiz['description'] ?? 'Assessment'); ?></p>
        </div>

        <?php if ($questions_result->num_rows > 0): ?>
            <form method="POST">
                <?php 
                $num = 1;
                while ($q = $questions_result->fetch_assoc()): 
                    $q_text = isset($q['question']) ? $q['question'] : (isset($q['question_text']) ? $q['question_text'] : "Question Text Missing");
                    $qid = isset($q['id']) ? $q['id'] : (isset($q['question_id']) ? $q['question_id'] : $num);
                ?>
                    <div class="question-card">
                        <div class="q-title">
                            <span style="color:#FFD700; margin-right:8px;">Q<?php echo $num++; ?>.</span>
                            <?php echo htmlspecialchars($q_text); ?>
                        </div>
                        <div class="options-group">
                            <label class="option-label">
                                <input type="radio" name="q<?php echo $qid; ?>" value="A"> <span><?php echo htmlspecialchars($q['option_a']); ?></span>
                            </label>
                            <label class="option-label">
                                <input type="radio" name="q<?php echo $qid; ?>" value="B"> <span><?php echo htmlspecialchars($q['option_b']); ?></span>
                            </label>
                            <label class="option-label">
                                <input type="radio" name="q<?php echo $qid; ?>" value="C"> <span><?php echo htmlspecialchars($q['option_c']); ?></span>
                            </label>
                            <label class="option-label">
                                <input type="radio" name="q<?php echo $qid; ?>" value="D"> <span><?php echo htmlspecialchars($q['option_d']); ?></span>
                            </label>
                        </div>
                    </div>
                <?php endwhile; ?>
                <div class="form-actions">
                    <a href="studentQuiz.php" class="btn-cancel">Cancel Quiz</a>
                    <button type="submit" class="btn-submit">Submit Answers <i class="fa-solid fa-paper-plane" style="margin-left:8px;"></i></button>
                </div>
            </form>
        <?php else: ?>
            <div style="text-align:center; padding:50px; color:#aaa;">
                <i class="fa-solid fa-file-circle-question" style="font-size:3em; margin-bottom:15px; opacity:0.5;"></i>
                <p>No questions have been added to this quiz yet.</p>
                <button onclick="window.location.href='studentQuiz.php'" class="btn-back" style="margin-top:20px;">Back to List</button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>