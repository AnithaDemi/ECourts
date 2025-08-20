<?php
session_start();
include 'db_connect.php';
include 'case_alerts.php';


if (!isset($_GET['case_id']) || !is_numeric($_GET['case_id'])) {
    die("Invalid case ID.");
}

$case_id = intval($_GET['case_id']);

// Fetch case info
$case_sql = $conn->prepare("SELECT * FROM cases WHERE case_id = ?");
$case_sql->bind_param("i", $case_id);
$case_sql->execute();
$case_result = $case_sql->get_result();

if ($case_result->num_rows === 0) {
    die("Case not found.");
}
$case = $case_result->fetch_assoc();

// Fetch petitioners
$petitioners_result = $conn->query("SELECT name, address FROM petitioners WHERE case_id = $case_id");

// Fetch respondents
$respondents_result = $conn->query("SELECT name, profession FROM respondents WHERE case_id = $case_id");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Case Details</title>
    <style>
body {
    font-family: 'Segoe UI', sans-serif;
    margin: 0;
    padding: 0;
    background-color: #f4f6f9;
    /* overflow: hidden; */  /* ❌ remove or comment this */
}
    .main-wrapper {
        margin-left: 240px;
        padding: 20px;
        height: 100vh;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
    }

h2 {
    font-size: 28px;
    color: #2c3e50;
    margin: 0;
}
    .scroll-area {
        overflow-y: auto;
        flex-grow: 1;
        padding-right: 10px;
    }

    .section {
        background: #fff;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        margin-bottom: 25px;
    }

    .section h3 {
        font-size: 20px;
        color: #007bff;
        border-bottom: 1px solid #ddd;
        padding-bottom: 5px;
    }

    .row {
        margin-bottom: 12px;
    }

    .label {
        font-weight: 600;
        color: #555;
        display: inline-block;
        width: 180px;
    }

    .value {
        color: #333;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
    }

    th, td {
        padding: 10px;
        border: 1px solid #ddd;
        font-size: 14px;
    }

    th {
        background-color: #007bff;
        color: white;
        text-align: left;
    }

    tr:hover {
        background-color: #f1f1f1;
    }
            </style>
</head>
<body>
<div class="main-wrapper">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="margin: 0;">Case Details</h2>
       <!-- <a href="edit_case.php?case_id=<?= $case_id ?>" 
           style="background-color: #007bff; color: white; padding: 8px 16px; text-decoration: none; border-radius: 5px; font-size: 14px;">
            ✏️ Edit Case
        </a> -->
    </div>
    <div style="clear: both;"></div>
 <div class="scroll-area">
<div class="horizontal-sections">
    <!-- Section 1 -->
<div class="section">
    <h3>Basic Info</h3>
    <div class="row"><span class="label">Case Type:</span><span class="value"><?= htmlspecialchars($case['case_type']) ?></span></div>
    <div class="row"><span class="label">Case Number:</span><span class="value"><?= htmlspecialchars($case['case_number']) ?></span></div>
    <div class="row"><span class="label">Subject:</span><span class="value"><?= htmlspecialchars($case['subject']) ?></span></div>
    <div class="row"><span class="label">Court No:</span><span class="value"><?= htmlspecialchars($case['court_no']) ?></span></div>
    <div class="row"><span class="label">Cause List:</span><span class="value"><?= htmlspecialchars($case['cause_list']) ?></span></div>
</div>
<!-- Section 2: Parties -->
<div class="section">
    <h3>Parties Involved</h3>
    <div class="row"><span class="label">Justice:</span><span class="value"><?= htmlspecialchars($case['justice']) ?></span></div>

    <h4 style="margin-top: 20px;">Petitioners</h4>
    <?php if ($petitioners_result->num_rows > 0): ?>
        <table>
            <tr><th>Name</th><th>Address</th></tr>
            <?php while ($p = $petitioners_result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars($p['address']) ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No petitioners found.</p>
    <?php endif; ?>

    <h4 style="margin-top: 20px;">Respondents</h4>
    <?php if ($respondents_result->num_rows > 0): ?>
        <table>
            <tr><th>Name</th><th>Profession</th></tr>
            <?php while ($r = $respondents_result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($r['name']) ?></td>
                    <td><?= htmlspecialchars($r['profession']) ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No respondents found.</p>
    <?php endif; ?>
</div>
<!-- Section 3: Case Progress -->
<div class="section">
    <h3>Case Progress</h3>
    <div class="row"><span class="label">Advocate:</span><span class="value"><?= htmlspecialchars($case['advocate']) ?></span></div>
    <div class="row"><span class="label">Pending Stage:</span><span class="value"><?= htmlspecialchars($case['pending_stage']) ?></span></div>
    <div class="row"><span class="label">Last Pending Stage:</span><span class="value"><?= htmlspecialchars($case['last_pending_stage']) ?></span></div>
    <div class="row"><span class="label">Current Stage:</span><span class="value"><?= htmlspecialchars($case['current_stage']) ?></span></div>
    <div class="row"><span class="label">Posting Date:</span><span class="value"><?= date('d-m-Y', strtotime($case['posting_date'])) ?></span></div>
    <div class="row"><span class="label">Action Taken:</span><span class="value"><?= htmlspecialchars($case['action_taken']) ?></span></div>
    <div class="row"><span class="label">Remarks:</span><span class="value"><?= htmlspecialchars($case['remarks']) ?></span></div>
    <div class="row"><span class="label">Jurisdiction:</span><span class="value"><?= htmlspecialchars($case['jurisdiction']) ?></span></div>
    <div class="row"><span class="label">Mandal:</span><span class="value"><?= htmlspecialchars($case['mandal']) ?></span></div>
</div>
</div>
    </div>
    </div>
</body>
</html>
