<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$quiz_id = $_POST['quiz_id'];
$answers = $_POST['answers']; // associative array: [question_id => 'A']

// Fetch correct answers
$query = "SELECT question_id, correct_answer FROM quiz_questions WHERE quiz_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $quiz_id);
$stmt->execute();
$result = $stmt->get_result();

$total = $result->num_rows;
$score = 0;

while ($row = $result->fetch_assoc()) {
    $qid = $row['question_id'];
    $correct = $row['correct_answer'];

    if (isset($answers[$qid]) && $answers[$qid] === $correct) {
        $score++;
    }
}

// Save result
$insert = $conn->prepare("INSERT INTO quiz_results (student_id, quiz_id, score, total_items) VALUES (?, ?, ?, ?)");
$insert->bind_param("siii", $student_id, $quiz_id, $score, $total);
$insert->execute();

// Redirect to result page
header("Location: studentResults.php?quiz_id=$quiz_id&score=$score&total=$total");
exit();
?>
