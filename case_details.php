<?php
session_start();
include 'db_connect.php';
include 'header.php';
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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
    display: flex;
    margin-bottom: 10px;
    font-size: 15px;
    font-family: 'Segoe UI', sans-serif;
}

.label {
    width: 150px; /* You can adjust this width */
    font-weight: 600;
    color: #555;
    display: inline-block;
}

.separator {
    width: 10px;
    display: inline-block;
    text-align: center;
    color: #555;
}

.value {
    color: #333;
    flex: 1;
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
/*Responsive CSS*/

@media screen and (max-width: 768px) {
    .main-wrapper {
        margin-left: 0;
        padding: 15px;
    }

    .row {
        flex-direction: column;
        font-size: 14px;
    }

    .label, .separator, .value {
        width: 100%;
        display: block;
    }

    .label {
        margin-bottom: 4px;
    }

    .separator {
        display: none;
    }

    table, thead, tbody, th, td, tr {
        display: block;
        width: 100%;
    }

    th {
        text-align: right;
        background-color: #007bff;
        color: white;
        padding-right: 50%;
    }

    td {
        text-align: right;
        padding-left: 50%;
        position: relative;
    }

    td::before {
        content: attr(data-label);
        position: absolute;
        left: 10px;
        top: 10px;
        font-weight: bold;
        color: #333;
        white-space: nowrap;
    }
}
</style>
</head>
<body>
<div class="main-wrapper">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="margin: 0;">Case Details</h2>
        <a href="edit_case.php?case_id=<?= $case_id ?>" 
           style="background-color: #007bff; color: white; padding: 8px 16px;margin-right:60px; text-decoration: none; border-radius: 5px; font-size: 14px;">
            ✏️ Edit Case
        </a>
    </div>
    <div style="clear: both;"></div>
 <div class="scroll-area">
<div class="horizontal-sections">
    <!-- Section 1 -->
<div class="section">
<h3><i class="fas fa-info-circle"></i> Basic Info</h3>
        <div class="row"><i class="fas fa-tags"></i>&nbsp;&nbsp;<span class="label">Category</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['case_category']) ?></span></div>
    <div class="row"><i class="fas fa-flag"></i>&nbsp;&nbsp;<span class="label">Status</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['status']) ?></span></div>
    <div class="row"><i class="fas fa-clipboard-list"></i>&nbsp;&nbsp;<span class="label">Type</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['case_type']) ?></span></div>
    <div class="row"><i class="fas fa-hashtag"></i>&nbsp;&nbsp;<span class="label">Number</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['case_number']) ?></span></div>
    <div class="row"><i class="fas fa-file-alt"></i>&nbsp;&nbsp;<span class="label">Subject</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['subject']) ?></span></div>
    <div class="row"><i class="fas fa-gavel"></i>&nbsp;&nbsp;<span class="label">Court No</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['court_no']) ?></span></div>
    <div class="row"><i class="fas fa-list"></i> &nbsp;&nbsp;<span class="label">Cause List</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['cause_list']) ?></span></div>
    <div class="row"><i class="fas fa-user-tie"></i>&nbsp;&nbsp; <span class="label">Justice</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['justice']) ?></span></div>
</div>
<!-- Section 2: Parties -->
<div class="section">
<h3><i class="fas fa-users"></i> &nbsp;Parties Involved</h3>
    <h4 style="margin-top: 20px;"><i class="fas fa-user"></i>&nbsp; Petitioners</h4>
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

    <h4 style="margin-top: 20px;"><i class="fas fa-user-shield"></i>&nbsp; Respondents</h4>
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
 <h3><i class="fas fa-chart-line"></i>&nbsp; Case Progress</h3>
     <div class="row"><i class="fas fa-user-circle"></i> &nbsp;&nbsp;<span class="label">Advocate</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['advocate']) ?></span></div>
    <div class="row"><i class="fas fa-hourglass-half"></i>&nbsp; &nbsp;<span class="label">Pending Stage</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['pending_stage']) ?></span></div>
    <div class="row"><i class="fas fa-history"></i>&nbsp;&nbsp; <span class="label">Last Pending Stage</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['last_pending_stage']) ?></span></div>
    <div class="row"><i class="fas fa-tasks"></i> &nbsp;&nbsp;<span class="label">Current Stage</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['current_stage']) ?></span></div>
    <div class="row"><i class="fas fa-calendar-alt"></i>&nbsp; &nbsp;<span class="label">Posting Date</span><span class="separator">:</span><span class="value"><?= date('d-m-Y', strtotime($case['posting_date'])) ?></span></div>
    <div class="row"><i class="fas fa-hammer"></i>&nbsp;&nbsp; <span class="label">Action Taken</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['action_taken']) ?></span></div>
    <div class="row"><i class="fas fa-comments"></i>&nbsp; &nbsp;<span class="label">Remarks</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['remarks']) ?></span></div>
    <div class="row"><i class="fas fa-map-marker-alt"></i>&nbsp;&nbsp; <span class="label">Jurisdiction</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['jurisdiction']) ?></span></div>
    <div class="row"><i class="fas fa-location-arrow"></i>&nbsp; &nbsp;<span class="label">Mandal</span><span class="separator">:</span><span class="value"><?= htmlspecialchars($case['mandal']) ?></span></div>
<?php
$subject = $case['subject'] ?? ''; // Subject from the case
$mandal = $case['mandal'] ?? '';   // Mandal from the case
$location_name = '';
$map_query = '';

// Try to extract village/location name from subject
if (!empty($subject)) {
    // Looks for pattern like "at <village name> village" or just "at <village>"
    if (preg_match('/\bat\s+([a-zA-Z\s]+?)(?:\s+village|\s|$)/i', $subject, $matches)) {
        $village = trim($matches[1]);

        // You can optionally validate the village name here, e.g., against a list of known villages

        $location_name = $village . ' Village ';
        $map_query = urlencode($location_name);
    }
}

// Fallback to mandal if village not found
if (empty($location_name) && !empty($mandal)) {
    $location_name = $mandal . ' ';
    $map_query = urlencode($location_name);
}

// Final fallback to district
if (empty($location_name)) {
    $location_name = 'Rangareddy District, Telangana';
    $map_query = urlencode($location_name);
}
?>

<div style="margin-top: 20px;">
    <h4><i class="fas fa-map-marker-alt"></i>&nbsp; Location: <?= htmlspecialchars($location_name) ?></h4>

    <?php if ($location_name !== 'Location not specified'): ?>
        <div style="width: 100%; height: 250px; border-radius: 8px; overflow: hidden;">
            <iframe
                width="100%"
                height="100%"
                frameborder="0"
                style="border:0;"
                src="https://www.google.com/maps?q=<?= $map_query ?>&output=embed"
                allowfullscreen>
            </iframe>
        </div>
    <?php else: ?>
        <p style="color: red; font-style: italic;">⚠️ No location found in subject to show on map.</p>
    <?php endif; ?>
</div>


</div>

</div>
    </div>
    </div>
</body>
</html>
