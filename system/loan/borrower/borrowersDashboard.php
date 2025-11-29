<?php
require_once '../db.php';
session_start();

// Check if borrower is logged in
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'borrower') {
    header('Location: borrowerLogin.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user info
$stmt = $pdo->prepare("SELECT name, email, phone, status, password FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    echo "<p>User not found. <a href='borrowerLogin.php'>Login</a></p>";
    exit;
}

$status = $user['status'];
$_SESSION['user_name'] = $user['name'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];

    if ($password !== '') {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, password=? WHERE id=?")
            ->execute([$name, $email, $phone, $hashed, $user_id]);
    } else {
        $pdo->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?")
            ->execute([$name, $email, $phone, $user_id]);
    }

    $_SESSION['user_name'] = $name;
    header("Location: borrowersDashboard.php");
    exit;
}

// Fetch loans
$stmt = $pdo->prepare("SELECT * FROM loans WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$loans = $stmt->fetchAll();

// Fetch payments grouped by loan
$stmt = $pdo->prepare("
    SELECT loan_id, amount_paid, created_at 
    FROM payments 
    WHERE loan_id IN (SELECT id FROM loans WHERE user_id = ?)
    ORDER BY created_at ASC
");
$stmt->execute([$user_id]);
$allPayments = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);

// Sum total payments per loan
$totalPayments = [];
foreach ($allPayments as $loanId => $payments) {
    $sum = 0;
    foreach ($payments as $p) $sum += $p['amount_paid'];
    $totalPayments[$loanId] = $sum;
}

// Simple payoff logic
function paymentStatus($loanAmount, $paid) {
    if ($paid <= 0) return "Pending";
    if ($paid >= $loanAmount) return "Fully Paid";
    return "Partially Paid";
}

// ----------------------
// START: KPI CALCULATIONS
// ----------------------
$total_borrowed = 0;
$total_paid_all = 0;
$total_outstanding = 0;
$active_loans = 0;
$completed_loans = 0;

foreach ($loans as $loan) {
    $paid = $totalPayments[$loan['id']] ?? 0;
    $remaining = $loan['amount'] - $paid;

    $total_borrowed += $loan['amount'];
    $total_paid_all += $paid;
    $total_outstanding += $remaining;

    if ($remaining > 0) {
        $active_loans++;
    } else {
        // Only count as 'completed' if it has been paid
        if ($paid > 0) { 
            $completed_loans++;
        }
    }
}
// ----------------------
// END: KPI CALCULATIONS
// ----------------------


// ----------------------
// NOTIFICATIONS
// ----------------------
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Borrower Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --primary:#dc2626;
    --primary-hover:#ef4444;
    --bg-light:#f3f4f6;
    --bg-dark:#121622;
    --card-light:#fff;
    --card-dark:#1e283b;
    --text-light:#111827;
    --text-dark:#e5e7eb;
}
body { font-family:'Inter',sans-serif; background:var(--bg-light); color:var(--text-light); }
[data-bs-theme="dark"] body { background:var(--bg-dark); color:var(--text-dark); }

header {
    background:var(--primary); color:white; padding:25px; text-align:center; position:relative;
}

.card-loan {
    background:var(--card-light); padding:20px; border-radius:15px;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
}
[data-bs-theme="dark"] .card-loan {
    background:var(--card-dark);
}

/* START: KPI CARD STYLE */
.kpi-card {
    background: var(--card-light);
    padding: 20px;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}
[data-bs-theme="dark"] .kpi-card {
    background: var(--card-dark);
}
.kpi-card h5 {
    font-size: 0.95rem;
    font-weight: 600;
    color: #6c757d; /* Muted text color */
    margin-bottom: 8px;
}
[data-bs-theme="dark"] .kpi-card h5 {
    color: #adb5bd;
}
.kpi-card p {
    font-size: 1.75rem;
    font-weight: 700;
    margin-bottom: 0;
    color: var(--primary); /* Using the theme's primary red */
}
/* END: KPI CARD STYLE */

#notifBell {
    position:absolute; left:20px; top:20px; cursor:pointer; font-size:28px; background:none; border:none;
}

#notifPanel {
    position:fixed; left:20px; top:70px; width:260px; background:var(--card-light);
    padding:15px; border-radius:15px; display:none; box-shadow:0 6px 20px rgba(0,0,0,0.2);
    z-index:9999;
}
[data-bs-theme="dark"] #notifPanel {
    background:var(--card-dark);
}

#themeToggle {
    position:absolute; right:20px; top:20px; background:none; border:none; font-size:26px; cursor:pointer;
}
</style>
</head>
<body>

<button id="themeToggle">🌙</button>

<button id="notifBell">
    🔔
    <?php if(count($notifications) > 0): ?>
        <span class="badge bg-danger"><?=count($notifications)?></span>
    <?php endif; ?>
</button>

<div id="notifPanel">
    <h6>Notifications</h6>
    <?php if(!$notifications): ?>
        <p style="color:gray;">No notifications.</p>
    <?php else: ?>
        <?php foreach($notifications as $n): ?>
            <div style="border-bottom:1px solid gray; padding:5px 0;">
                <p><?=htmlspecialchars($n['message'])?></p>
                <small style="color:gray;"><?=htmlspecialchars($n['created_at'])?></small>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<header>
    <h1>Borrower Dashboard</h1>
    <p>Welcome, <?=htmlspecialchars($_SESSION['user_name'])?> |
        Status: <strong><?=htmlspecialchars($status)?></strong></p>

    <div class="mt-2">
        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#profileModal">Edit Profile</button>
        <a href="apply_loans.php" class="btn btn-light">Apply Loan</a>
        <a href="pay_loan.php" class="btn btn-light">Pay Loan</a>
        <a href="../logout.php" class="btn btn-light">Logout</a>
    </div>
</header>

<div class="container mt-4">

    <h3 class="mb-3">Your Financial Overview</h3>
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="kpi-card">
                <h5>Total Outstanding</h5>
                <p>₱<?=number_format($total_outstanding, 2)?></p>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="kpi-card">
                <h5>Total Paid</h5>
                <p>₱<?=number_format($total_paid_all, 2)?></p>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="kpi-card">
                <h5>Active Loans</h5>
                <p><?=$active_loans?></p>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="kpi-card">
                <h5>Completed Loans</h5>
                <p><?=$completed_loans?></p>
            </div>
        </div>
    </div>
    <hr class="mb-4">
    <h3>Your Loans</h3>

    <?php if(!$loans): ?>
        <p>No loans yet.</p>
    <?php else: ?>
        <div class="row">
        <?php foreach($loans as $loan): 
            $paid = $totalPayments[$loan['id']] ?? 0;
            $remaining = $loan['amount'] - $paid;
            $statusPay = paymentStatus($loan['amount'], $paid);
        ?>
            <div class="col-md-4 mt-3">
                <div class="card-loan">
                    <h5><?=htmlspecialchars($loan['loan_id'])?></h5>
                    <p><strong>Amount:</strong> ₱<?=number_format($loan['amount'],2)?></p>
                    <p><strong>Paid:</strong> ₱<?=number_format($paid,2)?></p>
                    <p><strong>Remaining:</strong> ₱<?=number_format($remaining,2)?></p>
                    <p><strong>Status:</strong> <?=$statusPay?></p>
                    <p><strong>Date:</strong> <?=$loan['created_at']?></p>

                    <?php if(isset($allPayments[$loan['id']])): ?>
                    <details>
                        <summary>Payment History</summary>
                        <?php foreach($allPayments[$loan['id']] as $p): ?>
                            <div>₱<?=number_format($p['amount_paid'],2)?> - <?=$p['created_at']?></div>
                        <?php endforeach; ?>
                    </details>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>


<div class="modal fade" id="profileModal">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5>Edit Profile</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="update_profile" value="1">

                <label>Name</label>
                <input type="text" name="name" class="form-control" value="<?=$user['name']?>" required>

                <label>Email</label>
                <input type="email" name="email" class="form-control" value="<?=$user['email']?>" required>

                <label>Phone</label>
                <input type="text" name="phone" class="form-control" value="<?=$user['phone']?>" required>

                <label>New Password</label>
                <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current">
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button class="btn btn-success">Save</button>
            </div>
        </form>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// THEME TOGGLE
const htmlEl = document.documentElement;
const themeBtn = document.getElementById("themeToggle");

if(localStorage.getItem("theme") === "dark"){
    htmlEl.setAttribute("data-bs-theme","dark");
    themeBtn.textContent = "☀️";
}

themeBtn.onclick = () => {
    const mode = htmlEl.getAttribute("data-bs-theme") === "dark" ? "light" : "dark";
    htmlEl.setAttribute("data-bs-theme", mode);
    themeBtn.textContent = mode === "dark" ? "☀️" : "🌙";
    localStorage.setItem("theme", mode);
};

// NOTIFICATION PANEL
const bell = document.getElementById("notifBell");
const panel = document.getElementById("notifPanel");

bell.onclick = () => {
    panel.style.display = panel.style.display === "block" ? "none" : "block";
};

window.onclick = function(e){
    if (!bell.contains(e.target) && !panel.contains(e.target)) {
        panel.style.display = "none";
    }
};
</script>

</body>
</html>